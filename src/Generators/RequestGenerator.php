<?php

namespace MarghineILabs\MarghineGen\Generators;

use MarghineILabs\MarghineGen\Resolvers\ValidationRuleResolver;

/**
 * Generates Store and Update FormRequest classes.
 *
 * Produces:
 *   app/Http/Requests/Store{ModelName}Request.php
 *   app/Http/Requests/Update{ModelName}Request.php
 */
class RequestGenerator extends BaseGenerator
{
    protected function outputPath(array $module): string
    {
        // Returns path for Store request; Update is written in buildContent too.
        return $this->appPath('app', 'Http', 'Requests', 'Store'.$module['name'].'Request.php');
    }

    protected function buildContent(array $module): string
    {
        $this->generateUpdateRequest($module);

        return $this->generateStoreRequest($module);
    }

    protected function generateStoreRequest(array $module): string
    {
        $resolver = new ValidationRuleResolver;
        $rules = $resolver->resolveRules($module['fields'], forUpdate: false);
        $rules = array_merge($rules, $this->relationRules($module, false));
        $rulesBody = $resolver->toPhpArray($rules, 12);
        $namespace = $this->namespace('Http', 'Requests');
        $name = $module['name'];

        $stub = $this->getStub('request.stub');

        return $this->replacePlaceholders($stub, [
            'NAMESPACE' => $namespace,
            'CLASS_NAME' => "Store{$name}Request",
            'AUTHORIZE_POLICY' => "'{$this->toSnakeCase($name)}.create'",
            'RULES' => $rulesBody,
        ]);
    }

    protected function generateUpdateRequest(array $module): void
    {
        $resolver = new ValidationRuleResolver;
        $rules = $resolver->resolveRules($module['fields'], forUpdate: true);
        $rules = array_merge($rules, $this->relationRules($module, true));
        $rulesBody = $resolver->toPhpArray($rules, 12);
        $namespace = $this->namespace('Http', 'Requests');
        $name = $module['name'];

        $stub = $this->getStub('request.stub');
        $content = $this->replacePlaceholders($stub, [
            'NAMESPACE' => $namespace,
            'CLASS_NAME' => "Update{$name}Request",
            'AUTHORIZE_POLICY' => "'{$this->toSnakeCase($name)}.update'",
            'RULES' => $rulesBody,
        ]);

        $path = $this->appPath('app', 'Http', 'Requests', "Update{$name}Request.php");

        $isDryRun = $this->globalSchema['_options']['dry_run'] ?? false;
        $isForce = $this->globalSchema['_options']['force'] ?? false;
        if ($isDryRun) {
            return;
        }
        if (file_exists($path) && ! $isForce) {
            return;
        }

        if (file_exists($path) && $isForce) {
            $existing = file_get_contents($path);
            if (is_string($existing) && $existing !== '') {
                $content = $this->mergePreservedBlocks($content, $existing);
            }
        }

        $this->ensureDirectory(dirname($path));
        file_put_contents($path, $content);
    }

    protected function toSnakeCase(string $name): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $name));
    }

    protected function relationRules(array $module, bool $forUpdate): array
    {
        $rules = [];

        foreach (($module['relationships'] ?? []) as $relationship) {
            if (($relationship['type'] ?? null) !== 'belongsTo') {
                continue;
            }

            $foreignKey = $relationship['foreign_key'] ?? $this->inferForeignKey($relationship['model']);
            $table = $this->resolveTableForModel($relationship['model']);
            $prefix = $forUpdate ? 'sometimes|' : 'required|';

            $rules[$foreignKey] = $prefix."integer|exists:{$table},id";
        }

        return $rules;
    }

    protected function resolveTableForModel(string $model): string
    {
        foreach (($this->globalSchema['modules'] ?? []) as $module) {
            if (($module['name'] ?? null) === $model) {
                return $module['table'] ?? $this->toSnakeCase($model).'s';
            }
        }

        return $this->toSnakeCase($model).'s';
    }

    protected function inferForeignKey(string $model): string
    {
        return $this->toSnakeCase($model).'_id';
    }
}
