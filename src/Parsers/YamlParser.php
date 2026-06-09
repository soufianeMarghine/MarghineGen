<?php

namespace MarghineILabs\MarghineGen\Parsers;

use Illuminate\Support\Str;
use MarghineILabs\MarghineGen\Exceptions\SchemaValidationException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Parses a YAML blueprint file into a normalized PHP array.
 *
 * Handles:
 *  - Loading and parsing the YAML file
 *  - Normalizing keys to snake_case
 *  - Providing consistent defaults so generators never have to check for missing keys
 */
class YamlParser
{
    /**
     * Parse a YAML file into a normalized schema array.
     *
     * @throws \RuntimeException on file read failure
     * @throws SchemaValidationException on YAML parse failure
     */
    public function parse(string $filePath): array
    {
        if (! is_readable($filePath)) {
            throw new \RuntimeException("Cannot read file: {$filePath}");
        }

        try {
            $raw = Yaml::parseFile($filePath);
        } catch (ParseException $e) {
            throw new \RuntimeException("YAML parse error in {$filePath}: ".$e->getMessage());
        }

        if (! is_array($raw)) {
            throw new \RuntimeException('Invalid schema: the YAML file must be a mapping (associative array).');
        }

        return $this->normalize($raw);
    }

    /**
     * Parse a YAML string directly (useful for testing).
     */
    public function parseString(string $yaml): array
    {
        $raw = Yaml::parse($yaml);

        return $this->normalize($raw ?? []);
    }

    // ── Normalization ─────────────────────────────────────────────────────────

    protected function normalize(array $raw): array
    {
        return [
            'project' => $this->normalizeProject($raw['project'] ?? []),
            'settings' => $this->normalizeSettings($raw['settings'] ?? []),
            'modules' => $this->normalizeModules($raw['modules'] ?? []),
        ];
    }

    protected function normalizeProject(array $p): array
    {
        return [
            'name' => $p['name'] ?? 'Application',
            'description' => $p['description'] ?? '',
            'namespace' => $p['namespace'] ?? 'App',
            'database' => $p['database'] ?? 'mysql',
            'author' => $p['author'] ?? '',
        ];
    }

    protected function normalizeSettings(array $s): array
    {
        $api = $s['api'] ?? [];
        $auth = $s['auth'] ?? [];
        $permissions = $s['permissions'] ?? [];
        $generate = $s['generate'] ?? [];

        return [
            'api' => [
                'enabled' => (bool) ($api['enabled'] ?? true),
                'prefix' => $api['prefix'] ?? 'api/v1',
                'version' => $api['version'] ?? 'v1',
            ],
            'auth' => [
                'driver' => $auth['driver'] ?? 'sanctum',
                'guard' => $auth['guard'] ?? 'web',
            ],
            'permissions' => [
                'guard' => $permissions['guard'] ?? ($auth['guard'] ?? 'web'),
                'teams_enabled' => (bool) ($permissions['teams_enabled'] ?? false),
                'team_id' => $permissions['team_id'] ?? null,
            ],
            'generate' => [
                'models' => (bool) ($generate['models'] ?? true),
                'migrations' => (bool) ($generate['migrations'] ?? true),
                'controllers' => (bool) ($generate['controllers'] ?? true),
                'services' => (bool) ($generate['services'] ?? true),
                'requests' => (bool) ($generate['requests'] ?? true),
                'resources' => (bool) ($generate['resources'] ?? true),
                'policies' => (bool) ($generate['policies'] ?? true),
                'seeders' => (bool) ($generate['seeders'] ?? true),
                'permissions_seeders' => (bool) ($generate['permissions_seeders'] ?? true),
                'factories' => (bool) ($generate['factories'] ?? true),
                'tests' => (bool) ($generate['tests'] ?? true),
                'routes' => (bool) ($generate['routes'] ?? true),
            ],
        ];
    }

    protected function normalizeModules(array $modules): array
    {
        return array_map(fn ($m) => $this->normalizeModule($m), $modules);
    }

    protected function normalizeModule(array $m): array
    {
        return [
            'name' => $m['name'],
            'table' => $m['table'] ?? $this->toTableName($m['name']),
            'fields' => $this->normalizeFields($m['fields'] ?? []),
            'relationships' => $this->normalizeRelationships($m['relationships'] ?? []),
            'computations' => $m['computations'] ?? [],
            'scopes' => $m['scopes'] ?? [],
            'observers' => $m['observers'] ?? [],
            'permissions' => $this->normalizePermissions($m['permissions'] ?? []),
            'workflow' => $this->normalizeWorkflow($m['workflow'] ?? []),
            'audit' => $this->normalizeAudit($m['audit'] ?? []),
            'tenancy' => $this->normalizeTenancy($m['tenancy'] ?? []),
            'soft_deletes' => (bool) ($m['soft_deletes'] ?? false),
            'timestamps' => $m['timestamps'] ?? true,
        ];
    }

    protected function normalizePermissions(mixed $permissions): array
    {
        if (! is_array($permissions)) {
            return ['rules' => [], 'super_roles' => []];
        }

        $rules = [];
        $superRoles = [];

        if (array_is_list($permissions)) {
            foreach ($permissions as $entry) {
                if (! is_array($entry) || empty($entry['action'])) {
                    continue;
                }

                $checks = [];
                if (! empty($entry['checks']) && is_array($entry['checks'])) {
                    $checks = array_values(array_filter($entry['checks'], 'is_string'));
                } elseif (! empty($entry['check']) && is_string($entry['check'])) {
                    $checks = [$entry['check']];
                }

                if (empty($checks)) {
                    $checks = ['authenticated'];
                }

                $rules[] = [
                    'action' => (string) $entry['action'],
                    'checks' => $checks,
                ];
            }

            return ['rules' => $rules, 'super_roles' => []];
        }

        $superRolesRaw = $permissions['super_roles'] ?? [];
        if (is_array($superRolesRaw)) {
            $superRoles = array_values(array_filter($superRolesRaw, 'is_string'));
        }

        $matrix = $permissions['matrix'] ?? [];
        if (is_array($matrix)) {
            foreach ($matrix as $action => $checks) {
                if (is_string($checks)) {
                    $checks = [$checks];
                }

                if (! is_array($checks)) {
                    continue;
                }

                $rules[] = [
                    'action' => (string) $action,
                    'checks' => array_values(array_filter($checks, 'is_string')),
                ];
            }
        }

        return ['rules' => $rules, 'super_roles' => $superRoles];
    }

    protected function normalizeWorkflow(mixed $workflow): array
    {
        if (! is_array($workflow)) {
            return [
                'enabled' => false,
                'status_field' => 'status',
                'states' => [],
                'initial' => null,
                'transitions' => [],
            ];
        }

        $states = [];
        if (is_array($workflow['states'] ?? null)) {
            $states = array_values(array_unique(array_filter($workflow['states'], 'is_string')));
        }

        $transitions = [];
        if (is_array($workflow['transitions'] ?? null)) {
            foreach ($workflow['transitions'] as $transition) {
                if (! is_array($transition)) {
                    continue;
                }

                $from = is_array($transition['from'] ?? null)
                    ? array_values(array_filter($transition['from'], 'is_string'))
                    : [is_string($transition['from'] ?? null) ? $transition['from'] : ''];
                $from = array_values(array_filter($from, fn (string $value) => $value !== ''));

                $to = $transition['to'] ?? null;
                if (! is_string($to) || $to === '') {
                    continue;
                }

                $name = $transition['name'] ?? null;
                $transitions[] = [
                    'name' => is_string($name) && $name !== '' ? $name : null,
                    'from' => $from,
                    'to' => $to,
                ];
            }
        }

        $enabled = (bool) ($workflow['enabled'] ?? false);
        if (! $enabled) {
            $enabled = ! empty($states) || ! empty($transitions);
        }

        $initial = $workflow['initial'] ?? null;
        if (! is_string($initial) || $initial === '') {
            $initial = $states[0] ?? null;
        }

        return [
            'enabled' => $enabled,
            'status_field' => is_string($workflow['status_field'] ?? null) && $workflow['status_field'] !== ''
                ? $workflow['status_field']
                : 'status',
            'states' => $states,
            'initial' => $initial,
            'transitions' => $transitions,
        ];
    }

    protected function normalizeAudit(mixed $audit): array
    {
        if (is_bool($audit)) {
            return [
                'enabled' => $audit,
                'channel' => 'stack',
                'events' => ['created', 'updated', 'deleted'],
            ];
        }

        if (! is_array($audit)) {
            return ['enabled' => false, 'channel' => 'stack', 'events' => ['created', 'updated', 'deleted']];
        }

        $events = $audit['events'] ?? ['created', 'updated', 'deleted'];
        if (! is_array($events)) {
            $events = ['created', 'updated', 'deleted'];
        }

        return [
            'enabled' => (bool) ($audit['enabled'] ?? false),
            'channel' => is_string($audit['channel'] ?? null) && $audit['channel'] !== '' ? $audit['channel'] : 'stack',
            'events' => array_values(array_filter($events, 'is_string')),
        ];
    }

    protected function normalizeTenancy(mixed $tenancy): array
    {
        if (is_bool($tenancy)) {
            return [
                'enabled' => $tenancy,
                'field' => 'tenant_id',
                'owner_column' => 'tenant_id',
            ];
        }

        if (! is_array($tenancy)) {
            return ['enabled' => false, 'field' => 'tenant_id', 'owner_column' => 'tenant_id'];
        }

        return [
            'enabled' => (bool) ($tenancy['enabled'] ?? false),
            'field' => is_string($tenancy['field'] ?? null) && $tenancy['field'] !== '' ? $tenancy['field'] : 'tenant_id',
            'owner_column' => is_string($tenancy['owner_column'] ?? null) && $tenancy['owner_column'] !== '' ? $tenancy['owner_column'] : 'tenant_id',
        ];
    }

    protected function normalizeFields(array $fields): array
    {
        return array_map(function (array $f): array {
            return [
                'name' => $f['name'],
                'type' => strtolower($f['type'] ?? 'string'),
                'length' => $f['length'] ?? null,
                'precision' => $f['precision'] ?? 8,
                'scale' => $f['scale'] ?? 2,
                'nullable' => (bool) ($f['nullable'] ?? false),
                'unique' => (bool) ($f['unique'] ?? false),
                'default' => $f['default'] ?? null,
                'values' => $f['values'] ?? [],     // for enum
                'validation' => $f['validation'] ?? null,
                'searchable' => (bool) ($f['searchable'] ?? false),
                'sortable' => (bool) ($f['sortable'] ?? false),
                'fillable' => (bool) ($f['fillable'] ?? true),
                'hidden' => (bool) ($f['hidden'] ?? false),
                'cast' => $f['cast'] ?? null,
            ];
        }, $fields);
    }

    protected function normalizeRelationships(array $rels): array
    {
        return array_map(function (array $r): array {
            return [
                'type' => $r['type'],
                'model' => $r['model'],
                'name' => $r['name'] ?? $this->inferRelationName($r),
                'foreign_key' => $r['foreign_key'] ?? null,
                'local_key' => $r['local_key'] ?? null,
                'through' => $r['through'] ?? null,
                'pivot_table' => $r['pivot_table'] ?? null,
                'pivot_fields' => $r['pivot_fields'] ?? [],
                'morph_name' => $r['morph_name'] ?? null,
            ];
        }, $rels);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    protected function toTableName(string $modelName): string
    {
        return Str::snake(Str::pluralStudly($modelName));
    }

    protected function inferRelationName(array $r): string
    {
        $model = Str::camel($r['model']);

        return in_array($r['type'], ['hasMany', 'belongsToMany', 'hasManyThrough'])
            ? Str::camel(Str::pluralStudly($r['model']))
            : $model;
    }
}
