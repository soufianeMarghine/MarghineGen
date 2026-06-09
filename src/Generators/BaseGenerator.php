<?php

namespace MarghineILabs\MarghineGen\Generators;

use Illuminate\Filesystem\Filesystem;
use MarghineILabs\MarghineGen\Exceptions\GenerationException;
use MarghineILabs\MarghineGen\GeneratedFile;
use MarghineILabs\MarghineGen\Resolvers\FieldTypeResolver;

/**
 * BaseGenerator — Template Method Pattern
 *
 * Every generator follows the same pipeline:
 *  1. Resolve the output path
 *  2. Load the stub
 *  3. Replace placeholders
 *  4. Write the file (unless dry-run)
 *  5. Return a GeneratedFile record
 */
abstract class BaseGenerator
{
    protected Filesystem $files;

    protected array $config;

    protected array $globalSchema;

    // Subclasses override these two to declare what they generate.
    abstract protected function outputPath(array $module): string;

    abstract protected function buildContent(array $module): string;

    public function __construct(array $config, array $globalSchema)
    {
        $this->config = $config;
        $this->globalSchema = $globalSchema;
        $this->files = new Filesystem;
    }

    /**
     * Run the generation pipeline for one module.
     */
    public function generate(array $module): GeneratedFile
    {
        try {
            $path = $this->outputPath($module);
            $content = $this->buildContent($module);

            $isDryRun = $this->globalSchema['_options']['dry_run'] ?? false;
            $isForce = $this->globalSchema['_options']['force'] ?? false;
            $exists = file_exists($path);

            if ($isDryRun) {
                return new GeneratedFile($path, $content, static::class, false);
            }

            if ($exists && ! $isForce) {
                return new GeneratedFile($path, $content, static::class, false, 'File already exists (use --force to overwrite)');
            }

            if ($exists && $isForce) {
                $existing = file_get_contents($path);
                if (is_string($existing) && $existing !== '') {
                    $content = $this->mergePreservedBlocks($content, $existing);
                }
            }

            $this->ensureDirectory(dirname($path));
            file_put_contents($path, $content);

            return new GeneratedFile($path, $content, static::class, true);

        } catch (\Throwable $e) {
            $name = $module['name'] ?? 'Unknown';
            throw new GenerationException(static::class, $name, $e->getMessage());
        }
    }

    // ── Stub loading ──────────────────────────────────────────────────────────

    /**
     * Load a stub file, checking for project-level overrides first.
     */
    protected function getStub(string $stubName): string
    {
        $projectStub = base_path("stubs/marghineGen/{$stubName}");
        $packageStub = dirname(__DIR__, 2)."/stubs/{$stubName}";

        $stubPath = file_exists($projectStub) ? $projectStub : $packageStub;

        if (! file_exists($stubPath)) {
            throw new \RuntimeException("Stub not found: {$stubName}");
        }

        return file_get_contents($stubPath);
    }

    // ── Placeholder replacement ────────────────────────────────────────────────

    /**
     * Replace {{ KEY }} style placeholders in a stub string.
     */
    protected function replacePlaceholders(string $stub, array $replacements): string
    {
        foreach ($replacements as $key => $value) {
            $stub = str_replace("{{ {$key} }}", (string) $value, $stub);
            $stub = str_replace("{{{$key}}}", (string) $value, $stub);
        }

        return $stub;
    }

    // ── Naming helpers ─────────────────────────────────────────────────────────

    protected function namespace(string ...$parts): string
    {
        $root = $this->globalSchema['project']['namespace'] ?? 'App';

        return implode('\\', array_filter([$root, ...$parts]));
    }

    protected function modelName(string $name): string
    {
        return $name; // already PascalCase
    }

    protected function tableName(array $module): string
    {
        return $module['table'] ?? strtolower($module['name']).'s';
    }

    protected function appPath(string ...$parts): string
    {
        $base = $this->config['output_path'] ?? base_path();

        return $base.DIRECTORY_SEPARATOR.implode(DIRECTORY_SEPARATOR, $parts);
    }

    // ── Code-building utilities ────────────────────────────────────────────────

    /**
     * Build a comma-separated list like: 'field1', 'field2'
     */
    protected function buildQuotedList(array $items): string
    {
        return implode(', ', array_map(fn ($i) => "'{$i}'", $items));
    }

    /**
     * Build a PHP array of strings: ['field1', 'field2']
     */
    protected function buildPhpArray(array $items, int $indent = 8): string
    {
        if (empty($items)) {
            return '[]';
        }
        $pad = str_repeat(' ', $indent);
        $lines = array_map(fn ($i) => "{$pad}    '{$i}',", $items);

        return "[\n".implode("\n", $lines)."\n{$pad}]";
    }

    /**
     * Extract fillable fields from the module schema.
     */
    protected function fillableFields(array $module): array
    {
        $fields = array_values(array_map(
            fn ($f) => $f['name'],
            array_filter($module['fields'], fn ($f) => $f['fillable'] !== false)
        ));

        // Include belongsTo foreign keys so validated relation ids can be mass-assigned.
        foreach (($module['relationships'] ?? []) as $rel) {
            if (($rel['type'] ?? null) !== 'belongsTo') {
                continue;
            }

            $foreignKey = $rel['foreign_key'] ?? $this->inferForeignKey($rel['model']);
            if (! in_array($foreignKey, $fields, true)) {
                $fields[] = $foreignKey;
            }
        }

        return $fields;
    }

    /**
     * Extract hidden fields (e.g. password).
     */
    protected function hiddenFields(array $module): array
    {
        return array_values(array_map(
            fn ($f) => $f['name'],
            array_filter($module['fields'], fn ($f) => $f['hidden'] === true)
        ));
    }

    /**
     * Extract fields that need Eloquent casts.
     */
    protected function castableFields(array $module, FieldTypeResolver $resolver): array
    {
        $casts = [];
        foreach ($module['fields'] as $field) {
            $cast = $resolver->toCast($field);
            if ($cast !== null) {
                $casts[$field['name']] = $cast;
            }
        }

        return $casts;
    }

    protected function ensureDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    protected function inferForeignKey(string $model): string
    {
        $snake = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $model));

        return $snake.'_id';
    }

    /**
     * Preserve user-owned code regions across forced regeneration.
     *
     * Marker format:
     *   // <marghinegen-preserve:block-id>
     *   ... custom code ...
     *   // </marghinegen-preserve:block-id>
     */
    protected function mergePreservedBlocks(string $newContent, string $existingContent): string
    {
        $pattern = '/\/\/ <marghinegen-preserve:([a-z0-9_-]+)>[\s\S]*?\/\/ <\/marghinegen-preserve:\1>/i';

        if (! preg_match_all($pattern, $newContent, $newMatches, PREG_SET_ORDER)) {
            return $newContent;
        }

        foreach ($newMatches as $newMatch) {
            $blockId = $newMatch[1] ?? null;
            if (! is_string($blockId) || $blockId === '') {
                continue;
            }

            $existingPattern = '/\/\/ <marghinegen-preserve:'.preg_quote($blockId, '/').'>[\s\S]*?\/\/ <\/marghinegen-preserve:'.preg_quote($blockId, '/').'>/i';
            if (! preg_match($existingPattern, $existingContent, $existingMatch)) {
                continue;
            }

            $newContent = str_replace($newMatch[0], $existingMatch[0], $newContent);
        }

        return $newContent;
    }
}
