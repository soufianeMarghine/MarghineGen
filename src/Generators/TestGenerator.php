<?php

namespace MarghineILabs\MarghineGen\Generators;

use Illuminate\Support\Str;

/**
 * Generates a Feature test class for the module's API endpoints.
 *
 * Produces: tests/Feature/{ModelName}Test.php
 *
 * Covers: index, store, show, update, delete endpoints
 * Uses Laravel Sanctum for auth.
 */
class TestGenerator extends BaseGenerator
{
    protected function outputPath(array $module): string
    {
        return $this->appPath('tests', 'Feature', $module['name'].'Test.php');
    }

    protected function buildContent(array $module): string
    {
        $name = $module['name'];
        $modelNs = $this->namespace('Models');
        $varName = lcfirst($name);
        $normalizedPrefix = $this->normalizeApiPrefix($this->globalSchema['settings']['api']['prefix'] ?? 'api/v1');
        $apiPrefix = 'api/'.$normalizedPrefix;
        $route = Str::kebab(Str::pluralStudly($name));
        $factory = $name.'::factory()';
        $table = $module['table'] ?? strtolower($name).'s';

        $stub = $this->getStub('test.stub');

        return $this->replacePlaceholders($stub, [
            'MODEL_NAMESPACE' => $modelNs,
            'CLASS_NAME' => $name.'Test',
            'MODEL_NAME' => $name,
            'VAR_NAME' => $varName,
            'FACTORY' => $factory,
            'API_PREFIX' => $apiPrefix,
            'ROUTE_PREFIX' => $route,
            'TABLE_NAME' => $table,
        ]);
    }

    protected function normalizeApiPrefix(string $prefix): string
    {
        $normalized = trim($prefix, '/');
        if (str_starts_with($normalized, 'api/')) {
            $normalized = substr($normalized, 4);
        }

        return $normalized === '' ? 'v1' : $normalized;
    }
}
