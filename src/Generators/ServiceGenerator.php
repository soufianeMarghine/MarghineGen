<?php

namespace MarghineILabs\MarghineGen\Generators;

/**
 * Generates a Service class — the business logic layer.
 *
 * Produces: app/Services/{ModelName}Service.php
 *
 * Encapsulates all DB interactions (index, store, update, delete)
 * so the controller stays thin.
 * Includes filter/search support for searchable fields.
 */
class ServiceGenerator extends BaseGenerator
{
    protected function outputPath(array $module): string
    {
        return $this->appPath('app', 'Services', $module['name'].'Service.php');
    }

    protected function buildContent(array $module): string
    {
        $name = $module['name'];
        $namespace = $this->namespace('Services');
        $modelNs = $this->namespace('Models');
        $varName = lcfirst($name);

        $searchFields = $this->getSearchableFields($module);
        $searchable = $this->buildSearchBlock($searchFields);
        $filterableFields = $this->getFilterableFields($module);
        $filters = $this->buildFilterBlock($filterableFields);
        $advancedFilters = $this->buildAdvancedFilterBlock(
            $filterableFields,
            $this->getDateFilterableFields($module),
            $this->getRangeFilterableFields($module),
            $this->getRelationshipFilterMap($module),
        );
        $sortableFields = $this->getSortableFields($module);
        $sortable = $this->buildSortableBlock($sortableFields);

        $stub = $this->getStub('service.stub');

        return $this->replacePlaceholders($stub, [
            'NAMESPACE' => $namespace,
            'MODEL_NAMESPACE' => $modelNs,
            'CLASS_NAME' => $name.'Service',
            'MODEL_NAME' => $name,
            'VAR_NAME' => $varName,
            'SEARCH_BLOCK' => $searchable,
            'FILTER_BLOCK' => $filters,
            'ADVANCED_FILTER_BLOCK' => $advancedFilters,
            'SORTABLE_BLOCK' => $sortable,
        ]);
    }

    protected function getSearchableFields(array $module): array
    {
        return array_values(array_map(
            fn ($f) => $f['name'],
            array_filter($module['fields'], fn ($f) => $f['searchable'])
        ));
    }

    protected function getSortableFields(array $module): array
    {
        return array_values(array_map(
            fn ($f) => $f['name'],
            array_filter($module['fields'], fn ($f) => $f['sortable'])
        ));
    }

    protected function getFilterableFields(array $module): array
    {
        return array_values(array_map(
            fn ($f) => $f['name'],
            array_filter($module['fields'], fn ($f) => ! in_array($f['type'], ['text', 'longtext', 'json'], true))
        ));
    }

    protected function getDateFilterableFields(array $module): array
    {
        return array_values(array_map(
            fn ($f) => $f['name'],
            array_filter($module['fields'], fn ($f) => in_array($f['type'], ['date', 'datetime', 'timestamp'], true))
        ));
    }

    protected function getRangeFilterableFields(array $module): array
    {
        return array_values(array_map(
            fn ($f) => $f['name'],
            array_filter($module['fields'], fn ($f) => in_array($f['type'], ['integer', 'biginteger', 'float', 'double', 'decimal', 'money', 'date', 'datetime', 'timestamp'], true))
        ));
    }

    protected function getRelationshipFilterMap(array $module): array
    {
        $map = [];

        foreach (($module['relationships'] ?? []) as $relationship) {
            if (($relationship['type'] ?? null) !== 'belongsTo') {
                continue;
            }

            $alias = $relationship['name'] ?? lcfirst($relationship['model']);
            $foreignKey = $relationship['foreign_key'] ?? $this->inferForeignKey($relationship['model']);
            $map[$alias] = $foreignKey;
        }

        return $map;
    }

    protected function buildSearchBlock(array $fields): string
    {
        if (empty($fields)) {
            return '// No searchable fields defined';
        }

        $block = "        if (\$search = \$filters['search'] ?? null) {\n";
        $block .= "            \$query->where(function (\$q) use (\$search) {\n";

        $first = array_shift($fields);
        $block .= "                \$q->where('{$first}', 'like', \"%{\$search}%\")";

        if (! empty($fields)) {
            foreach ($fields as $field) {
                $block .= "\n                    ->orWhere('{$field}', 'like', \"%{\$search}%\")";
            }
        }

        $block .= ';';
        $block .= "\n            });\n";
        $block .= '        }';

        return $block;
    }

    protected function buildFilterBlock(array $fields): string
    {
        if (empty($fields)) {
            return '// No exact-match filters defined';
        }

        $list = $this->buildQuotedList($fields);

        return "        foreach ([{$list}] as \$field) {\n"
             ."            if (array_key_exists(\$field, \$filters) && \$filters[\$field] !== null && \$filters[\$field] !== '') {\n"
             ."                \$query->where(\$field, \$filters[\$field]);\n"
             ."            }\n"
             .'        }';
    }

    protected function buildAdvancedFilterBlock(array $fields, array $dateFields, array $rangeFields, array $relationMap): string
    {
        $lines = [];

        foreach ($fields as $field) {
            $lines[] = "        if (! empty(\$filters['{$field}_in']) && is_array(\$filters['{$field}_in'])) {";
            $lines[] = "            \$query->whereIn('{$field}', \$filters['{$field}_in']);";
            $lines[] = '        }';
        }

        foreach ($rangeFields as $field) {
            $lines[] = "        if (array_key_exists('{$field}_min', \$filters) && \$filters['{$field}_min'] !== null && \$filters['{$field}_min'] !== '') {";
            $lines[] = "            \$query->where('{$field}', '>=', \$filters['{$field}_min']);";
            $lines[] = '        }';
            $lines[] = "        if (array_key_exists('{$field}_max', \$filters) && \$filters['{$field}_max'] !== null && \$filters['{$field}_max'] !== '') {";
            $lines[] = "            \$query->where('{$field}', '<=', \$filters['{$field}_max']);";
            $lines[] = '        }';
        }

        foreach ($dateFields as $field) {
            $lines[] = "        if (! empty(\$filters['{$field}_from'])) {";
            $lines[] = "            \$query->whereDate('{$field}', '>=', \$filters['{$field}_from']);";
            $lines[] = '        }';
            $lines[] = "        if (! empty(\$filters['{$field}_to'])) {";
            $lines[] = "            \$query->whereDate('{$field}', '<=', \$filters['{$field}_to']);";
            $lines[] = '        }';
        }

        foreach ($relationMap as $relationAlias => $foreignKey) {
            $lines[] = "        if (array_key_exists('{$relationAlias}', \$filters) && \$filters['{$relationAlias}'] !== null && \$filters['{$relationAlias}'] !== '') {";
            $lines[] = "            \$query->where('{$foreignKey}', \$filters['{$relationAlias}']);";
            $lines[] = '        }';
            $lines[] = "        if (! empty(\$filters['{$relationAlias}_ids']) && is_array(\$filters['{$relationAlias}_ids'])) {";
            $lines[] = "            \$query->whereIn('{$foreignKey}', \$filters['{$relationAlias}_ids']);";
            $lines[] = '        }';
        }

        if (empty($lines)) {
            return '// No advanced filters defined';
        }

        return implode("\n", $lines);
    }

    protected function inferForeignKey(string $model): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $model)).'_id';
    }

    protected function buildSortableBlock(array $fields): string
    {
        if (empty($fields)) {
            return "        \$query->orderBy('created_at', 'desc');";
        }

        $allowed = array_values(array_unique(array_merge($fields, ['id', 'created_at', 'updated_at'])));
        $list = $this->buildQuotedList($allowed);

        return "        \$sortBy = \$filters['sort_by'] ?? 'created_at';\n"
             ."        \$sortDir = strtolower((string) (\$filters['sort_dir'] ?? 'desc'));\n"
             ."        if (! in_array(\$sortDir, ['asc', 'desc'], true)) {\n"
             ."            \$sortDir = 'desc';\n"
             ."        }\n"
             ."        if (! in_array(\$sortBy, [{$list}], true)) {\n"
             ."            \$sortBy = 'created_at';\n"
             ."        }\n"
               .'        $query->orderBy($sortBy, $sortDir);';
    }
}
