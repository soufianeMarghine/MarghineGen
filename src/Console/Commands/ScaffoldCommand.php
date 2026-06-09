<?php

namespace MarghineILabs\MarghineGen\Console\Commands;

use Illuminate\Console\Command;
use MarghineILabs\MarghineGen\Exceptions\SchemaValidationException;
use MarghineILabs\MarghineGen\MarghineGen;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

/**
 * php artisan marghineGen:scaffold [schema] [target] [--fresh] [--skip-install] [--force]
 */
class ScaffoldCommand extends Command
{
    protected $signature = 'marghineGen:scaffold
                            {schema : Path to YAML blueprint file}
                            {target : Target directory for the new Laravel project}
                            {--fresh : Delete target directory if it already exists}
                            {--skip-install : Skip Laravel create-project and only generate code into target}
                            {--force : Overwrite existing generated files}';

    protected $description = 'Scaffold a full Laravel project then generate MarghineGen modules into it';

    public function handle(MarghineGen $marghineGen): int
    {
        $schemaPath = $this->resolvePath((string) $this->argument('schema'));
        $targetPath = $this->resolvePath((string) $this->argument('target'));

        if (! file_exists($schemaPath)) {
            $this->error("Blueprint file not found: {$schemaPath}");

            return self::FAILURE;
        }

        $skipInstall = (bool) $this->option('skip-install');
        $fresh = (bool) $this->option('fresh');

        if (! $skipInstall) {
            if (is_dir($targetPath)) {
                if ($fresh) {
                    $this->warn("Deleting existing directory: {$targetPath}");
                    $this->deleteDirectory($targetPath);
                } else {
                    $this->error("Target directory already exists: {$targetPath}");
                    $this->line('Use <comment>--fresh</comment> to recreate it, or <comment>--skip-install</comment> to generate into it.');

                    return self::FAILURE;
                }
            }

            $this->info("Scaffolding Laravel app in: {$targetPath}");
            $installExitCode = $this->runComposerCreateProject($targetPath);

            if ($installExitCode !== 0) {
                $this->error("Laravel project scaffolding failed with exit code {$installExitCode}.");

                return self::FAILURE;
            }
        } elseif (! is_dir($targetPath)) {
            $this->error("Target directory does not exist: {$targetPath}");
            $this->line('When using <comment>--skip-install</comment>, target must be an existing Laravel project directory.');

            return self::FAILURE;
        }

        $this->info("Generating modules from blueprint into: {$targetPath}");

        try {
            $configured = config('marghineGen', []);
            $configured['output_path'] = $targetPath;

            $generator = new MarghineGen($configured);

            $result = $generator->generate($schemaPath, [
                'force' => (bool) $this->option('force'),
            ]);
        } catch (SchemaValidationException $e) {
            $this->error('Schema validation failed:');
            foreach ($e->getValidationErrors() as $err) {
                $this->line("  <fg=red>✗</> {$err}");
            }

            return self::FAILURE;
        } catch (Throwable $e) {
            $this->error('Generation error: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info("Done. Laravel app + generated code is ready at: {$targetPath}");
        $this->line('Total generated files: <comment>'.$result->totalFilesGenerated().'</comment>');

        return self::SUCCESS;
    }

    protected function runComposerCreateProject(string $targetPath): int
    {
        $composer = PHP_OS_FAMILY === 'Windows' ? 'composer.bat' : 'composer';
        $command = sprintf(
            '%s create-project laravel/laravel %s --no-interaction --prefer-dist',
            $composer,
            escapeshellarg($targetPath)
        );

        $this->line("<fg=gray>Running: {$command}</>");
        passthru($command, $exitCode);

        return (int) $exitCode;
    }

    protected function resolvePath(string $path): string
    {
        if (str_starts_with($path, '/') || (strlen($path) > 1 && $path[1] === ':')) {
            return $path;
        }

        return getcwd().DIRECTORY_SEPARATOR.$path;
    }

    protected function deleteDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }

        rmdir($directory);
    }
}
