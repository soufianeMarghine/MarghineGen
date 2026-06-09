<?php

namespace MarghineILabs\MarghineGen\Console\Commands;

use Illuminate\Console\Command;
use MarghineILabs\MarghineGen\Parsers\SchemaValidator;
use MarghineILabs\MarghineGen\Parsers\YamlParser;

/**
 * php artisan marghineGen:validate [schema]
 * Validate a YAML blueprint without generating any files.
 */
class ValidateCommand extends Command
{
    protected $signature = 'marghineGen:validate
                            {schema : Path to your YAML blueprint file}';

    protected $description = 'Validate a MarghineGen YAML blueprint without generating files';

    public function handle(): int
    {
        $schemaPath = $this->argument('schema');

        if (! file_exists($schemaPath)) {
            $this->error("File not found: {$schemaPath}");

            return self::FAILURE;
        }

        $this->info("Validating blueprint: <comment>{$schemaPath}</comment>");

        try {
            $parser = new YamlParser;
            $schema = $parser->parse($schemaPath);
        } catch (\Throwable $e) {
            $this->error('YAML parse error: '.$e->getMessage());

            return self::FAILURE;
        }

        $validator = new SchemaValidator;
        $errors = $validator->validate($schema);

        if (empty($errors)) {
            $moduleCount = count($schema['modules'] ?? []);
            $this->line("\n  <fg=green;options=bold>✓ Blueprint is valid!</>");
            $this->line("  Project : <comment>{$schema['project']['name']}</comment>");
            $this->line("  Modules : <comment>{$moduleCount}</comment>\n");

            return self::SUCCESS;
        }

        $this->line("\n  <fg=red;options=bold>✗ Validation failed with ".count($errors)." error(s):</>\n");
        foreach ($errors as $error) {
            $this->line("  <fg=red>•</> {$error}");
        }
        $this->line('');

        return self::FAILURE;
    }
}
