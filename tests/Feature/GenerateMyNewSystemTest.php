<?php

use MarghineILabs\MarghineGen\MarghineGen;

test('generates my new system into var folder', function () {
    $schemaPath = dirname(__DIR__, 2).'/examples/my-new-system.yml';
    $outputPath = dirname(__DIR__, 2).'/var/my-new-system';

    if (! is_dir($outputPath)) {
        mkdir($outputPath, 0777, true);
    }

    expect(file_exists($schemaPath))->toBeTrue();

    $generator = new MarghineGen(['output_path' => $outputPath]);
    $result = $generator->generate($schemaPath, ['force' => true]);

    expect($result->hasErrors())->toBeFalse();
    expect($result->totalFilesGenerated())->toBeGreaterThan(20);

    $expectedFiles = [
        $outputPath.'/app/Models/Customer.php',
        $outputPath.'/app/Models/Deal.php',
        $outputPath.'/app/Models/Activity.php',
        $outputPath.'/app/Http/Controllers/Api/CustomerController.php',
        $outputPath.'/app/Http/Controllers/Api/DealController.php',
        $outputPath.'/app/Http/Controllers/Api/ActivityController.php',
        $outputPath.'/database/seeders/PermissionsSeeder.php',
        $outputPath.'/routes/api.php',
    ];

    foreach ($expectedFiles as $path) {
        expect(file_exists($path))->toBeTrue();
    }
});
