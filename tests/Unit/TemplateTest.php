<?php

# $KYAULabs: TemplateTest.php kyau@aura.kyaulabs 2026/12/16 -0800 Exp $

declare(strict_types=1);

use KYAULabs\Aurora;

test('htmlHeader renders distinct and repeated variables literally', function (array $bindings) {
    $site = new Aurora('variables.html', '/cdn', false, false, __DIR__ . '/fixtures/overlay');
    foreach ($bindings as $name => $value) {
        $site->$name = $value;
    }

    ob_start();
    $result = $site->htmlHeader();
    $output = ob_get_clean();

    expect($result)->toBeTrue()
        ->and($output)->toBe('Cost $1.00 and ' . $bindings['tax'] . '; Cost $1.00 {{ unknown }}' . "\n");

    $report = $site->testVariables();
    expect(substr_count($report, 'price: Cost $1.00'))->toBe(1)
        ->and($report)->toContain('tax: ' . $bindings['tax'])
        ->and($report)->not->toContain('unknown')
        ->and($report)->not->toContain('css: array(data)');
})->with([
    'price first' => [['price' => 'Cost $1.00', 'tax' => 'tax']],
    'tax first' => [['tax' => 'tax', 'price' => 'Cost $1.00']],
    'backreferences and template syntax' => [[
        'price' => 'Cost $1.00',
        'tax' => '${2} \1 \\\\server\share {{ price }} {% css() %}' . "\n",
    ]],
]);

test('htmlHeader renders a placeholder spanning the 4 KiB boundary', function () {
    $file = tempnam(sys_get_temp_dir(), 'aurora_');
    $padding = str_repeat('x', 4092);
    try {
        file_put_contents($file, $padding . '{{ price }} and {{ tax }}');
        $site = new Aurora(basename($file), '/cdn', false, false, dirname($file));
        $site->price = 'Cost $1.00';
        $site->tax = 'tax';

        ob_start();
        $site->htmlHeader();
        $output = ob_get_clean();

        expect($output)->toEndWith('Cost $1.00 and tax');
    } finally {
        unlink($file);
    }
});

// vim: ft=php sts=4 sw=4 ts=4 et :
