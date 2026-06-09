<?php

namespace MarghineILabs\MarghineGen\Generators;

use MarghineILabs\MarghineGen\Resolvers\FieldTypeResolver;
use MarghineILabs\MarghineGen\Resolvers\RelationshipResolver;

/**
 * Generates an Eloquent Model class.
 *
 * Produces: app/Models/{ModelName}.php
 *
 * Includes:
 *  - $fillable / $hidden / $casts
 *  - All relationship methods
 *  - Computed accessor methods
 *  - Local query scopes
 *  - SoftDeletes trait when configured
 */
class ModelGenerator extends BaseGenerator
{
    protected function outputPath(array $module): string
    {
        return $this->appPath('app', 'Models', $module['name'].'.php');
    }

    protected function buildContent(array $module): string
    {
        $fieldResolver = new FieldTypeResolver;
        $relResolver = new RelationshipResolver;
        $namespace = $this->namespace('Models');
        $modelName = $module['name'];
        $workflow = $module['workflow'] ?? [];
        $tenancy = $module['tenancy'] ?? [];
        $audit = $module['audit'] ?? [];

        // ── Imports ──────────────────────────────────────────────────────────
        $uses = [
            'use Illuminate\\Database\\Eloquent\\Factories\\HasFactory;',
            'use Illuminate\\Database\\Eloquent\\Model;',
        ];

        if ($module['soft_deletes']) {
            $uses[] = 'use Illuminate\\Database\\Eloquent\\SoftDeletes;';
        }

        if (($tenancy['enabled'] ?? false) === true) {
            $uses[] = 'use Illuminate\\Database\\Eloquent\\Builder;';
        }

        if (($audit['enabled'] ?? false) === true) {
            $uses[] = 'use Illuminate\\Support\\Facades\\Log;';
        }

        $relImports = $relResolver->requiredImports($module['relationships'], $namespace);
        foreach ($relImports as $import) {
            if ($import !== "{$namespace}\\{$modelName}") {
                $uses[] = "use {$import};";
            }
        }

        sort($uses);
        $usesBlock = implode("\n", array_unique($uses));

        // ── Traits ────────────────────────────────────────────────────────────
        $traits = "    use HasFactory;\n";
        if ($module['soft_deletes']) {
            $traits .= "    use SoftDeletes;\n";
        }
        $traits .= "\n";

        // ── $fillable ─────────────────────────────────────────────────────────
        $fillable = $this->buildPhpArray($this->fillableFields($module));
        $hidden = $this->buildPhpArray($this->hiddenFields($module));

        // ── $casts ────────────────────────────────────────────────────────────
        $castsArray = $this->castableFields($module, $fieldResolver);
        $castsBlock = $this->buildCastsBlock($castsArray);

        // ── $table ────────────────────────────────────────────────────────────
        $tableDecl = "    protected \$table = '{$module['table']}';\n";

        // ── timestamps ────────────────────────────────────────────────────────
        $timestampsDecl = $module['timestamps'] === false
            ? "    public \$timestamps = false;\n"
            : '';

        // ── Relationship methods ───────────────────────────────────────────────
        $relationshipMethods = '';
        foreach ($module['relationships'] as $rel) {
            $relationshipMethods .= $relResolver->buildMethod($rel, $modelName);
        }

        // ── Accessor methods (computations) ───────────────────────────────────
        $accessorMethods = '';
        foreach ($module['computations'] as $comp) {
            $accessorMethods .= $this->buildComputedMethod($comp);
        }

        // ── Scope methods ─────────────────────────────────────────────────────
        $scopeMethods = '';
        foreach ($module['scopes'] as $scope) {
            $scopeMethods .= $this->buildScopeMethod($scope);
        }

        $workflowConstants = $this->buildWorkflowConstants($workflow);
        $workflowMethods = $this->buildWorkflowMethods($workflow);
        $bootedMethod = $this->buildBootedMethod($workflow, $tenancy, $audit, $modelName);

        // ── Assemble ──────────────────────────────────────────────────────────
        $stub = $this->getStub('model.stub');

        return $this->replacePlaceholders($stub, [
            'NAMESPACE' => $namespace,
            'USES' => $usesBlock,
            'CLASS_NAME' => $modelName,
            'TRAITS' => $traits,
            'TABLE_DECLARATION' => $tableDecl,
            'TIMESTAMPS_DECLARATION' => $timestampsDecl,
            'FILLABLE' => $fillable,
            'HIDDEN' => $hidden,
            'CASTS' => $castsBlock,
            'WORKFLOW_CONSTANTS' => $workflowConstants,
            'BOOTED_METHOD' => $bootedMethod,
            'RELATIONSHIPS' => $relationshipMethods,
            'ACCESSORS' => $accessorMethods,
            'SCOPES' => $scopeMethods,
            'WORKFLOW_METHODS' => $workflowMethods,
        ]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    protected function buildCastsBlock(array $casts): string
    {
        if (empty($casts)) {
            return '[]';
        }
        $lines = [];
        foreach ($casts as $field => $cast) {
            $lines[] = "        '{$field}' => '{$cast}',";
        }

        return "[\n".implode("\n", $lines)."\n    ]";
    }

    protected function buildComputedMethod(array $comp): string
    {
        $methodName = 'get'.str_replace('_', '', ucwords($comp['name'], '_')).'Attribute';
        $formula = $this->indentFormula($comp['formula'], 8);
        $returnType = ($comp['type'] ?? '') === 'boolean' ? 'bool' : 'mixed';

        return <<<PHP


    /**
     * Computed: {$comp['name']}
     */
    public function {$methodName}(): {$returnType}
    {
{$formula}
    }
PHP;
    }

    protected function buildScopeMethod(array $scope): string
    {
        $scopeName = 'scope'.ucfirst($scope['name']);
        $params = '';
        if (! empty($scope['params'])) {
            $paramList = implode(', ', array_map(fn ($p) => "\${$p}", $scope['params']));
            $params = ", {$paramList}";
        }

        $queryExpr = trim($scope['query']);

        return <<<PHP


    public function {$scopeName}(\Illuminate\Database\Eloquent\Builder \$query{$params}): \Illuminate\Database\Eloquent\Builder
    {
        return \$query->{$queryExpr};
    }
PHP;
    }

    protected function indentFormula(string $formula, int $spaces): string
    {
        $pad = str_repeat(' ', $spaces);
        $lines = explode("\n", trim($formula));

        return implode("\n", array_map(fn ($l) => $pad.$l, $lines));
    }

    protected function buildWorkflowConstants(array $workflow): string
    {
        if (! ($workflow['enabled'] ?? false)) {
            return '';
        }

        $states = $workflow['states'] ?? [];
        if (empty($states)) {
            return '';
        }

        $lines = [];
        foreach ($states as $state) {
            $const = strtoupper(preg_replace('/[^a-z0-9]+/i', '_', $state));
            $const = trim($const, '_');
            $lines[] = "    public const STATUS_{$const} = '{$state}';";
        }

        return implode("\n", $lines);
    }

    protected function buildWorkflowMethods(array $workflow): string
    {
        if (! ($workflow['enabled'] ?? false)) {
            return '';
        }

        $statusField = $workflow['status_field'] ?? 'status';
        $transitions = $workflow['transitions'] ?? [];

        $allowedMap = [];
        foreach ($transitions as $transition) {
            $fromList = $transition['from'] ?? [];
            $to = $transition['to'] ?? null;
            if (! is_string($to) || $to === '' || ! is_array($fromList)) {
                continue;
            }

            foreach ($fromList as $from) {
                if (! is_string($from) || $from === '') {
                    continue;
                }
                $allowedMap[$from][] = $to;
            }
        }

        foreach ($allowedMap as &$targets) {
            $targets = array_values(array_unique($targets));
        }

        $mapExport = var_export($allowedMap, true);

        return <<<PHP


    public function canTransitionTo(string \$targetState): bool
    {
        \$currentState = (string) \$this->{$statusField};
        \$allowed = {$mapExport};

        return in_array(\$targetState, \$allowed[\$currentState] ?? [], true);
    }

    public function transitionTo(string \$targetState, bool \$save = true): static
    {
        if (! \$this->canTransitionTo(\$targetState)) {
            throw new \LogicException("Invalid workflow transition from [{\$this->{$statusField}}] to [{\$targetState}].");
        }

        \$this->{$statusField} = \$targetState;
        if (\$save) {
            \$this->save();
        }

        return \$this;
    }
PHP;
    }

    protected function buildBootedMethod(array $workflow, array $tenancy, array $audit, string $modelName): string
    {
        $blocks = [];

        if (($tenancy['enabled'] ?? false) === true) {
            $field = $tenancy['field'] ?? 'tenant_id';
            $ownerColumn = $tenancy['owner_column'] ?? 'tenant_id';
            $blocks[] = <<<PHP
        static::addGlobalScope('tenant', function (Builder \$builder): void {
            if (! auth()->check()) {
                return;
            }

            \$user = auth()->user();
            \$tenantValue = data_get(\$user, '{$ownerColumn}', \$user?->getAuthIdentifier());
            if (\$tenantValue !== null) {
                \$builder->where(\$builder->qualifyColumn('{$field}'), \$tenantValue);
            }
        });

        static::creating(function (self \$model): void {
            if (! auth()->check()) {
                return;
            }

            if (blank(\$model->{$field})) {
                \$user = auth()->user();
                \$tenantValue = data_get(\$user, '{$ownerColumn}', \$user?->getAuthIdentifier());
                if (\$tenantValue !== null) {
                    \$model->{$field} = \$tenantValue;
                }
            }
        });
PHP;
        }

        if (($workflow['enabled'] ?? false) === true && is_string($workflow['initial'] ?? null) && $workflow['initial'] !== '') {
            $statusField = $workflow['status_field'] ?? 'status';
            $initial = $workflow['initial'];
            $blocks[] = <<<PHP
        static::creating(function (self \$model): void {
            if (blank(\$model->{$statusField})) {
                \$model->{$statusField} = '{$initial}';
            }
        });
PHP;
        }

        if (($audit['enabled'] ?? false) === true) {
            $events = array_values(array_filter($audit['events'] ?? [], 'is_string'));
            $channel = is_string($audit['channel'] ?? null) && $audit['channel'] !== '' ? $audit['channel'] : 'stack';
            foreach ($events as $event) {
                $payloadLine = $event === 'updated'
                    ? "                'changes' => \$model->getChanges(),\n"
                    : '';

                $blocks[] = "        static::{$event}(function (self \$model): void {\n"
                    ."            Log::channel('{$channel}')->info('{$modelName} {$event}', [\n"
                    ."                'id' => \$model->getKey(),\n"
                    ."                'actor_id' => auth()->id(),\n"
                    .$payloadLine
                    ."            ]);\n"
                    .'        });';
            }
        }

        if (empty($blocks)) {
            return '';
        }

        $body = implode("\n\n", $blocks);

        return <<<PHP


    protected static function booted(): void
    {
{$body}
    }
PHP;
    }
}
