<?php

namespace MarghineILabs\MarghineGen\Generators;

use MarghineILabs\MarghineGen\Resolvers\FieldTypeResolver;

/**
 * Generates a Model Factory for testing and seeding.
 *
 * Produces: database/factories/{ModelName}Factory.php
 *
 * Uses FieldTypeResolver to pick appropriate Faker methods per field type.
 */
class FactoryGenerator extends BaseGenerator
{
    protected function outputPath(array $module): string
    {
        return $this->appPath('database', 'factories', $module['name'].'Factory.php');
    }

    protected function buildContent(array $module): string
    {
        $modelNs = $this->namespace('Models');
        $name = $module['name'];
        $resolver = new FieldTypeResolver;
        $defBlock = $this->buildDefinitionBlock($module, $resolver);

        $stub = $this->getStub('factory.stub');

        return $this->replacePlaceholders($stub, [
            'MODEL_NAMESPACE' => $modelNs,
            'CLASS_NAME' => $name.'Factory',
            'MODEL_NAME' => $name,
            'DEFINITION' => $defBlock,
        ]);
    }

    protected function buildDefinitionBlock(array $module, FieldTypeResolver $resolver): string
    {
        $fields = $module['fields'] ?? [];
        $relationships = $module['relationships'] ?? [];
        $lines = [];

        foreach ($relationships as $rel) {
            if (($rel['type'] ?? null) !== 'belongsTo') {
                continue;
            }

            $foreignKey = $rel['foreign_key'] ?? $this->inferForeignKey($rel['model']);
            $relatedModelFqcn = '\\'.$this->namespace('Models').'\\'.$rel['model'];
            $lines[] = "            '{$foreignKey}' => {$relatedModelFqcn}::factory()->create()->id,";
        }

        foreach ($fields as $field) {
            if (in_array($field['name'], ['id', 'created_at', 'updated_at', 'deleted_at'])) {
                continue;
            }

            if ($this->isBelongsToForeignKey($field['name'], $relationships)) {
                continue;
            }

            $faker = $resolver->toFaker($field);

            if (($field['unique'] ?? false) && str_starts_with($faker, 'fake()->')) {
                $faker = preg_replace('/^fake\(\)->/', 'fake()->unique()->', $faker) ?? $faker;
            }

            if ($field['nullable']) {
                $faker = "fake()->optional()->passthrough({$faker})";
            }

            $lines[] = "            '{$field['name']}' => {$faker},";
        }

        return implode("\n", $lines);
    }

    protected function isBelongsToForeignKey(string $fieldName, array $relationships): bool
    {
        foreach ($relationships as $rel) {
            if (($rel['type'] ?? null) !== 'belongsTo') {
                continue;
            }

            $foreignKey = $rel['foreign_key'] ?? $this->inferForeignKey($rel['model']);
            if ($fieldName === $foreignKey) {
                return true;
            }
        }

        return false;
    }

    protected function inferForeignKey(string $model): string
    {
        $snake = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $model));

        return $snake.'_id';
    }
}
