<?php

namespace MarghineILabs\MarghineGen\Generators;

use MarghineILabs\MarghineGen\Resolvers\FieldTypeResolver;

/**
 * Generates a database migration file.
 *
 * Produces: database/migrations/{timestamp}_create_{table}_table.php
 *
 * Handles all field types, modifiers (nullable, unique, default), indexes,
 * foreign keys for belongsTo relationships, and soft deletes.
 */
class MigrationGenerator extends BaseGenerator
{
    protected function outputPath(array $module): string
    {
        $table = $module['table'];

        $existing = glob($this->appPath('database', 'migrations', '*_create_'.$table.'_table.php'));
        if (! empty($existing)) {
            return $existing[0];
        }

        $timestamp = date('Y_m_d_His');

        return $this->appPath('database', 'migrations', "{$timestamp}_create_{$table}_table.php");
    }

    protected function buildContent(array $module): string
    {
        $resolver = new FieldTypeResolver;
        $table = $module['table'];
        $columns = $this->buildColumns($module['fields'], $resolver);
        $foreignKeys = $this->buildForeignKeys($module['relationships']);
        $softDeletes = $module['soft_deletes'] ? "\n            \$table->softDeletes();" : '';

        $stub = $this->getStub('migration.stub');

        return $this->replacePlaceholders($stub, [
            'TABLE_NAME' => $table,
            'CLASS_NAME' => 'Create'.str_replace('_', '', ucwords($table, '_')).'Table',
            'COLUMNS' => $columns,
            'FOREIGN_KEYS' => $foreignKeys,
            'SOFT_DELETES' => $softDeletes,
        ]);
    }

    // ── Column building ───────────────────────────────────────────────────────

    protected function buildColumns(array $fields, FieldTypeResolver $resolver): string
    {
        $lines = [];

        foreach ($fields as $field) {
            $lines[] = $this->buildColumn($field, $resolver);
        }

        return implode("\n", $lines);
    }

    protected function buildColumn(array $field, FieldTypeResolver $resolver): string
    {
        ['method' => $method, 'args' => $args] = $resolver->toMigrationMethod($field);

        // Special handling for enum: pass values array inline
        if ($field['type'] === 'enum') {
            $values = $field['values'] ?? [];
            $quoted = implode("', '", $values);
            $argStr = "'{$field['name']}', ['{$quoted}']";
        } else {
            $argParts = ["'{$field['name']}'"];
            foreach ($args as $a) {
                $argParts[] = is_string($a) ? "'{$a}'" : $a;
            }
            $argStr = implode(', ', $argParts);
        }

        $line = "            \$table->{$method}({$argStr})";

        // Modifiers
        if ($field['nullable']) {
            $line .= '->nullable()';
        }
        if ($field['unique']) {
            $line .= '->unique()';
        }
        if ($field['default'] !== null) {
            $line .= '->default('.$this->phpValue($field['default']).')';
        }

        $line .= ';';

        return $line;
    }

    protected function buildForeignKeys(array $relationships): string
    {
        $lines = [];

        foreach ($relationships as $rel) {
            if ($rel['type'] !== 'belongsTo') {
                continue;
            }

            $fk = $rel['foreign_key'] ?? $this->inferForeignKey($rel['model']);
            $refTable = $this->resolveTableForModel($rel['model']);

            $lines[] = <<<SQL

            \$table->foreignId('{$fk}')
                  ->constrained('{$refTable}')
                  ->cascadeOnDelete();
SQL;
        }

        return implode("\n", $lines);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    protected function inferForeignKey(string $model): string
    {
        // ProductCategory → product_category_id
        $snake = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $model));

        return $snake.'_id';
    }

    protected function inferTableName(string $model): string
    {
        $snake = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $model));

        return $snake.'s';
    }

    protected function resolveTableForModel(string $model): string
    {
        foreach ($this->globalSchema['modules'] ?? [] as $module) {
            if (($module['name'] ?? null) === $model) {
                return $module['table'] ?? $this->inferTableName($model);
            }
        }

        return $this->inferTableName($model);
    }

    protected function phpValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_null($value)) {
            return 'null';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return "'{$value}'";
    }
}
