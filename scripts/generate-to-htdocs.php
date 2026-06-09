<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

use MarghineILabs\MarghineGen\MarghineGen;

$target = 'C:/xampp7.4/htdocs/peak-management';
$schema = __DIR__.'/../examples/task-management.yml';

if (!is_dir($target)) {
    mkdir($target, 0777, true);
}

$generator = new MarghineGen(['output_path' => $target]);
$result = $generator->generate($schema, ['force' => true]);

echo "GENERATED_AT: {$target}\n";
echo "TOTAL_FILES: {$result->totalFilesGenerated()}\n";
