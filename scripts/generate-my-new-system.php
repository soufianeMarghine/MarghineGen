<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

use MarghineILabs\MarghineGen\MarghineGen;

$schema = __DIR__.'/../examples/my-new-system.yml';
$target = __DIR__.'/../var/my-new-system';

if (! file_exists($schema)) {
    fwrite(STDERR, "Schema not found: {$schema}\n");
    exit(1);
}

if (! is_dir($target)) {
    mkdir($target, 0777, true);
}

try {
    $generator = new MarghineGen(['output_path' => realpath($target)]);
    $result = $generator->generate($schema, ['force' => true]);

    echo 'GENERATED_AT: '.realpath($target)."\n";
    echo 'TOTAL_FILES: '.$result->totalFilesGenerated()."\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage()."\n");
    exit(1);
}
