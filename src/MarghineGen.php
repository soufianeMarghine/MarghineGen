<?php

namespace MarghineILabs\MarghineGen;

use MarghineILabs\MarghineGen\Exceptions\SchemaValidationException;
use MarghineILabs\MarghineGen\Generators\BaseGenerator;
use MarghineILabs\MarghineGen\Generators\ControllerGenerator;
use MarghineILabs\MarghineGen\Generators\FactoryGenerator;
use MarghineILabs\MarghineGen\Generators\MigrationGenerator;
use MarghineILabs\MarghineGen\Generators\ModelGenerator;
use MarghineILabs\MarghineGen\Generators\PermissionSeederGenerator;
use MarghineILabs\MarghineGen\Generators\PolicyGenerator;
use MarghineILabs\MarghineGen\Generators\RequestGenerator;
use MarghineILabs\MarghineGen\Generators\ResourceGenerator;
use MarghineILabs\MarghineGen\Generators\RouteGenerator;
use MarghineILabs\MarghineGen\Generators\SeederGenerator;
use MarghineILabs\MarghineGen\Generators\ServiceGenerator;
use MarghineILabs\MarghineGen\Generators\TestGenerator;
use MarghineILabs\MarghineGen\Parsers\SchemaValidator;
use MarghineILabs\MarghineGen\Parsers\YamlParser;

/**
 * MarghineGen — Core Engine
 *
 * Orchestrates the full generation pipeline:
 *  1. Parse YAML blueprint
 *  2. Validate schema integrity
 *  3. Run every generator for every module
 *  4. Collect and return results
 *
 * @author Soufiane Marghine <soufiane@marghine-labs.dev>
 */
class MarghineGen
{
    protected array $config;

    protected array $results = [];

    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    /**
     * Run the full generation pipeline for a given schema file path.
     *
     * @param  string  $schemaPath  Absolute path to the YAML blueprint file.
     * @param  array  $options  Runtime overrides (e.g. skip certain generators).
     */
    public function generate(string $schemaPath, array $options = []): GenerationResult
    {
        // ── 1. Parse ──────────────────────────────────────────────────────────
        $parser = new YamlParser;
        $schema = $parser->parse($schemaPath);

        // ── 2. Validate ───────────────────────────────────────────────────────
        $validator = new SchemaValidator;
        $errors = $validator->validate($schema);

        if (! empty($errors)) {
            throw new SchemaValidationException($errors);
        }

        // ── 3. Merge options into schema settings ─────────────────────────────
        $schema = $this->applyOptions($schema, $options);

        // ── 4. Run generators per module ──────────────────────────────────────
        $result = new GenerationResult($schema['project']['name'] ?? 'Application');

        foreach ($schema['modules'] as $moduleSchema) {
            $result->addModuleResults(
                $moduleSchema['name'],
                $this->generateModule($moduleSchema, $schema)
            );
        }

        // ── 5. Route file is project-level (one per schema) ───────────────────
        if ($schema['settings']['generate']['routes'] ?? true) {
            $routeGenerator = new RouteGenerator($this->config, $schema);
            $routeFile = $routeGenerator->generate();
            $result->addGlobal('routes', $routeFile);
        }

        if ($this->shouldGeneratePermissionsSeeder($schema)) {
            $configured = $this->config['generators']['permissions_seeder'] ?? PermissionSeederGenerator::class;
            $generatorClass = is_string($configured) && class_exists($configured)
                ? $configured
                : PermissionSeederGenerator::class;
            $permissionsSeederGenerator = new $generatorClass($this->config, $schema);
            $permissionsSeederFile = $permissionsSeederGenerator->generate();
            $result->addGlobal('permissions_seeder', $permissionsSeederFile);
        }

        return $result;
    }

    protected function shouldGeneratePermissionsSeeder(array $schema): bool
    {
        $generate = $schema['settings']['generate'] ?? [];

        if (! ($generate['seeders'] ?? true)) {
            return false;
        }

        if (! ($generate['permissions_seeders'] ?? true)) {
            return false;
        }

        foreach (($schema['modules'] ?? []) as $module) {
            $rules = $module['permissions']['rules'] ?? [];
            if (is_array($rules) && ! empty($rules)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate all files for a single module.
     */
    protected function generateModule(array $moduleSchema, array $globalSchema): array
    {
        $settings = $globalSchema['settings'] ?? [];
        $generate = $settings['generate'] ?? [];
        $moduleResults = [];

        foreach ($this->configuredModuleGenerators() as $key => $meta) {
            if ($generate[$key] ?? true) {
                /** @var BaseGenerator $generator */
                $generatorClass = $meta['class'];
                $generator = new $generatorClass($this->config, $globalSchema);
                $file = $generator->generate($moduleSchema);
                $moduleResults[$meta['label']] = $file;
            }
        }

        return $moduleResults;
    }

    /**
     * Build the module generator map from config with safe defaults.
     *
     * Array key = schema settings.generate key (plural)
     * label = result key used in GenerationResult
     */
    protected function configuredModuleGenerators(): array
    {
        $defaults = [
            'models' => ['config_key' => 'model', 'class' => ModelGenerator::class, 'label' => 'model'],
            'migrations' => ['config_key' => 'migration', 'class' => MigrationGenerator::class, 'label' => 'migration'],
            'controllers' => ['config_key' => 'controller', 'class' => ControllerGenerator::class, 'label' => 'controller'],
            'services' => ['config_key' => 'service', 'class' => ServiceGenerator::class, 'label' => 'service'],
            'requests' => ['config_key' => 'request', 'class' => RequestGenerator::class, 'label' => 'request'],
            'resources' => ['config_key' => 'resource', 'class' => ResourceGenerator::class, 'label' => 'resource'],
            'policies' => ['config_key' => 'policy', 'class' => PolicyGenerator::class, 'label' => 'policy'],
            'seeders' => ['config_key' => 'seeder', 'class' => SeederGenerator::class, 'label' => 'seeder'],
            'factories' => ['config_key' => 'factory', 'class' => FactoryGenerator::class, 'label' => 'factory'],
            'tests' => ['config_key' => 'test', 'class' => TestGenerator::class, 'label' => 'test'],
        ];

        $configured = $this->config['generators'] ?? [];

        foreach ($defaults as $schemaKey => &$meta) {
            $class = $configured[$meta['config_key']] ?? null;
            if (is_string($class) && class_exists($class)) {
                $meta['class'] = $class;
            }
        }

        return $defaults;
    }

    /**
     * Apply CLI options on top of schema settings.
     */
    protected function applyOptions(array $schema, array $options): array
    {
        if (! empty($options['only'])) {
            $only = (array) $options['only'];
            foreach ($schema['settings']['generate'] as $key => &$flag) {
                $flag = in_array($key, $only);
            }
        }

        if (! empty($options['skip'])) {
            $skip = (array) $options['skip'];
            foreach ($skip as $key) {
                $schema['settings']['generate'][$key] = false;
            }
        }

        // Make runtime options available to generators (dry-run/force).
        $schema['_options'] = [
            'dry_run' => (bool) ($options['dry_run'] ?? false),
            'force' => (bool) ($options['force'] ?? false),
        ];

        return $schema;
    }
}
