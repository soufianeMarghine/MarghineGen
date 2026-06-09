<?php

use MarghineILabs\MarghineGen\MarghineGen;

function createRealWorldWorkspace(): string
{
    $workspace = sys_get_temp_dir().'/marghinegen-real-world-'.uniqid('', true);
    mkdir($workspace, 0777, true);

    return $workspace;
}

test('generates task management system from real blueprint', function () {
    $workspace = createRealWorldWorkspace();
    $schemaPath = dirname(__DIR__, 2).'/examples/task-management.yml';

    expect(file_exists($schemaPath))->toBeTrue();

    $generator = new MarghineGen(['output_path' => $workspace]);
    $result = $generator->generate($schemaPath, ['force' => true]);

    expect($result->hasErrors())->toBeFalse();
    expect($result->totalFilesGenerated())->toBeGreaterThan(40);

    $expectedFiles = [
        $workspace.'/app/Models/Project.php',
        $workspace.'/app/Models/Task.php',
        $workspace.'/app/Services/ProjectService.php',
        $workspace.'/app/Services/TaskService.php',
        $workspace.'/app/Http/Controllers/Api/ProjectController.php',
        $workspace.'/app/Http/Controllers/Api/TaskController.php',
        $workspace.'/database/seeders/ProjectSeeder.php',
        $workspace.'/database/seeders/TaskSeeder.php',
        $workspace.'/routes/api.php',
    ];

    foreach ($expectedFiles as $path) {
        expect(file_exists($path))->toBeTrue();
    }
});
