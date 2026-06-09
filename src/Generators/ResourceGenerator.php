<?php

namespace MarghineILabs\MarghineGen\Generators;

/**
 * Generates an API Resource transformation class.
 *
 * Produces: app/Http/Resources/{ModelName}Resource.php
 *
 * Transforms model attributes to JSON automatically.
 * Includes all non-hidden fillable fields + timestamps.
 */
class ResourceGenerator extends BaseGenerator
{
    protected function outputPath(array $module): string
    {
        return $this->appPath('app', 'Http', 'Resources', $module['name'].'Resource.php');
    }

    protected function buildContent(array $module): string
    {
        $namespace = $this->namespace('Http', 'Resources');
        $name = $module['name'];
        $fieldsBlock = $this->buildFieldsArray($module);

        $stub = $this->getStub('resource.stub');

        return $this->replacePlaceholders($stub, [
            'NAMESPACE' => $namespace,
            'CLASS_NAME' => $name.'Resource',
            'FIELDS_ARRAY' => $fieldsBlock,
        ]);
    }

    protected function buildFieldsArray(array $module): string
    {
        $lines = ["            'id' => \$this->id,"];

        foreach ($module['fields'] as $field) {
            if ($field['hidden']) {
                continue;
            }
            $f = $field['name'];
            $lines[] = "            '{$f}' => \$this->{$f},";
        }

        // Add computed accessors
        foreach ($module['computations'] as $comp) {
            $camel = lcfirst(str_replace('_', '', ucwords($comp['name'], '_')));
            $lines[] = "            '{$comp['name']}' => \$this->{$camel},";
        }

        $lines[] = "            'created_at' => \$this->created_at,";
        $lines[] = "            'updated_at' => \$this->updated_at,";

        return implode("\n", $lines);
    }
}
