<?php

namespace MarghineILabs\MarghineGen\Resolvers;

/**
 * Builds Eloquent relationship method bodies from a normalized relationship definition.
 */
class RelationshipResolver
{
    /**
     * Build the PHP method string for a single relationship in a model.
     */
    public function buildMethod(array $rel, string $ownerModel): string
    {
        $type = $rel['type'];
        $targetModel = $rel['model'];
        $methodName = $rel['name'];
        $returnType = $this->returnType($type);

        $body = $this->buildBody($rel, $targetModel);

        return <<<PHP

    public function {$methodName}(): {$returnType}
    {
        return \$this->{$type}({$body});
    }
PHP;
    }

    /**
     * Return the Eloquent return type hint for a given relationship type.
     */
    protected function returnType(string $type): string
    {
        return match ($type) {
            'hasOne' => '\Illuminate\Database\Eloquent\Relations\HasOne',
            'hasMany' => '\Illuminate\Database\Eloquent\Relations\HasMany',
            'belongsTo' => '\Illuminate\Database\Eloquent\Relations\BelongsTo',
            'belongsToMany' => '\Illuminate\Database\Eloquent\Relations\BelongsToMany',
            'hasManyThrough' => '\Illuminate\Database\Eloquent\Relations\HasManyThrough',
            'hasOneThrough' => '\Illuminate\Database\Eloquent\Relations\HasOneThrough',
            'morphOne' => '\Illuminate\Database\Eloquent\Relations\MorphOne',
            'morphMany' => '\Illuminate\Database\Eloquent\Relations\MorphMany',
            'morphTo' => '\Illuminate\Database\Eloquent\Relations\MorphTo',
            'morphToMany' => '\Illuminate\Database\Eloquent\Relations\MorphToMany',
            default => '\Illuminate\Database\Eloquent\Relations\Relation',
        };
    }

    /**
     * Build the argument string passed to the relationship macro.
     */
    protected function buildBody(array $rel, string $targetModel): string
    {
        $parts = ["{$targetModel}::class"];

        switch ($rel['type']) {
            case 'hasOne':
            case 'hasMany':
                if ($rel['foreign_key']) {
                    $parts[] = "'{$rel['foreign_key']}'";
                }
                if ($rel['local_key']) {
                    $parts[] = "'{$rel['local_key']}'";
                }
                break;

            case 'belongsTo':
                if ($rel['foreign_key']) {
                    $parts[] = "'{$rel['foreign_key']}'";
                }
                if ($rel['local_key']) {
                    $parts[] = "'{$rel['local_key']}'";
                }
                break;

            case 'belongsToMany':
                if ($rel['pivot_table']) {
                    $parts[] = "'{$rel['pivot_table']}'";
                }
                if ($rel['foreign_key']) {
                    $parts[] = "'{$rel['foreign_key']}'";
                }
                if ($rel['local_key']) {
                    $parts[] = "'{$rel['local_key']}'";
                }
                break;

            case 'hasManyThrough':
            case 'hasOneThrough':
                if ($rel['through']) {
                    $parts = ["{$targetModel}::class", "{$rel['through']}::class"];
                }
                break;

            case 'morphTo':
                $parts = [];
                if ($rel['morph_name']) {
                    $parts[] = "'{$rel['morph_name']}'";
                }
                break;

            case 'morphOne':
            case 'morphMany':
            case 'morphToMany':
                if ($rel['morph_name']) {
                    $parts[] = "'{$rel['morph_name']}'";
                }
                break;
        }

        $args = implode(', ', $parts);

        // For belongsToMany, chain withPivot() if pivot fields are defined
        $chain = '';
        if ($rel['type'] === 'belongsToMany' && ! empty($rel['pivot_fields'])) {
            $pivotFields = implode("', '", $rel['pivot_fields']);
            $chain = "\n            ->withPivot('{$pivotFields}')\n            ->withTimestamps()";
        }

        return "{$args}{$chain}";
    }

    /**
     * Return all use-imports needed for a list of relationships.
     */
    public function requiredImports(array $relationships, string $namespace): array
    {
        $imports = [];
        foreach ($relationships as $rel) {
            $imports[] = "{$namespace}\\{$rel['model']}";
            if (! empty($rel['through'])) {
                $imports[] = "{$namespace}\\{$rel['through']}";
            }
        }

        return array_unique($imports);
    }
}
