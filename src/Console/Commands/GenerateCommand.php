<?php

namespace MarghineILabs\MarghineGen\Console\Commands;

use Illuminate\Console\Command;
use MarghineILabs\MarghineGen\Exceptions\SchemaValidationException;
use MarghineILabs\MarghineGen\GeneratedFile;
use MarghineILabs\MarghineGen\MarghineGen;
use Throwable;

/**
 * php artisan marghineGen:generate [schema] [--only=] [--skip=] [--dry-run] [--force]
 */
class GenerateCommand extends Command
{
    protected $signature = 'marghineGen:generate
                            {schema : Path to your YAML blueprint file (e.g. schema.yml)}
                            {--only=* : Only run specific generators (model,migration,controller,...)}
                            {--skip=* : Skip specific generators}
                            {--dry-run : Preview what would be generated without writing files}
                            {--force : Overwrite existing files without asking}';

    protected $description = 'Generate a complete Laravel application from a YAML blueprint (by Marghine Labs)';

    public function handle(MarghineGen $marghineGen): int
    {
        $schemaPath = $this->resolveSchemaPath($this->argument('schema'));

        if (! file_exists($schemaPath)) {
            $this->error("Blueprint file not found: {$schemaPath}");
            $this->line('  Tip: run <comment>php artisan marghineGen:init</comment> to generate a starter schema.');

            return self::FAILURE;
        }

        $this->printBanner();

        $options = [
            'only' => $this->option('only'),
            'skip' => $this->option('skip'),
            'dry_run' => $this->option('dry-run'),
            'force' => $this->option('force'),
        ];

        try {
            $this->info("  Parsing blueprint: <comment>{$schemaPath}</comment>\n");
            $result = $marghineGen->generate($schemaPath, $options);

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

        // ── Print results table ───────────────────────────────────────────────
        foreach ($result->getModules() as $moduleName => $files) {
            $this->line("\n  <fg=cyan;options=bold>[ {$moduleName} ]</>");

            /** @var GeneratedFile $file */
            foreach ($files as $type => $file) {
                $icon = $file->wasCreated() ? '<fg=green>✓</>' : '<fg=yellow>~</>';
                $status = $file->wasCreated() ? 'created' : 'skipped';
                $relPath = $this->relativePath($file->path);
                $this->line("    {$icon} <fg=white>{$relPath}</> <fg=gray>({$status})</>");
            }
        }

        // Global files
        foreach ($result->getGlobals() as $type => $file) {
            /** @var GeneratedFile $file */
            $icon = $file->wasCreated() ? '<fg=green>✓</>' : '<fg=yellow>~</>';
            $relPath = $this->relativePath($file->path);
            $this->line("\n    {$icon} <fg=white>{$relPath}</> <fg=gray>(routes)</>");
        }

        $total = $result->totalFilesGenerated();
        $this->line("\n  <fg=green;options=bold>✦ Done!</> Generated <options=bold>{$total}</> files.\n");

        if ($this->option('dry-run')) {
            $this->warn('  [Dry-run mode] No files were written.');
        }

        return self::SUCCESS;
    }

    protected function resolveSchemaPath(string $path): string
    {
        if (str_starts_with($path, '/') || (strlen($path) > 1 && $path[1] === ':')) {
            return $path;
        }

        return getcwd().DIRECTORY_SEPARATOR.$path;
    }

    protected function relativePath(string $absolutePath): string
    {
        $base = base_path();

        return str_replace($base.DIRECTORY_SEPARATOR, '', $absolutePath);
    }

    protected function printBanner(): void
    {
        $this->line('');
        $this->line('  <fg=cyan;options=bold>  _                   _____                     </> ');
        $this->line('  <fg=cyan;options=bold> | |    __ _ _ __ __ _|  ___|__  _ __ __ _  ___ </>');
        $this->line('  <fg=cyan;options=bold> | |   / _` | \'__/ _` | |_ / _ \| \'__/ _` |/ _ \</>');
        $this->line('  <fg=cyan;options=bold> | |__| (_| | | | (_| |  _| (_) | | | (_| |  __/</>');
        $this->line('  <fg=cyan;options=bold> |_____\__,_|_|  \__,_|_|  \___/|_|  \__, |\___|</>');
        $this->line('  <fg=cyan;options=bold>                                      |___/      </>');
        $this->line('  <fg=gray>  by Marghine Labs · github.com/marghine-labs/marghineGen</>');
        $this->line('');
    }
}
