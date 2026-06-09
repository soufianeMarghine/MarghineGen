<?php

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

return [

    /*
    |--------------------------------------------------------------------------
    | Default Output Path
    |--------------------------------------------------------------------------
    | Where MarghineGen writes generated files, relative to the Laravel app root.
    | Each module gets its own sub-directory per file type.
    */
    'output_path' => base_path(),

    /*
    |--------------------------------------------------------------------------
    | Namespace Root
    |--------------------------------------------------------------------------
    | The root namespace used in all generated PHP files.
    */
    'namespace' => 'App',

    /*
    |--------------------------------------------------------------------------
    | Default Generators
    |--------------------------------------------------------------------------
    | List of generator classes that run for every module in the schema.
    | You can add, remove, or replace generators here.
    */
    'generators' => [
        'model' => ModelGenerator::class,
        'migration' => MigrationGenerator::class,
        'controller' => ControllerGenerator::class,
        'service' => ServiceGenerator::class,
        'request' => RequestGenerator::class,
        'resource' => ResourceGenerator::class,
        'policy' => PolicyGenerator::class,
        'seeder' => SeederGenerator::class,
        'permissions_seeder' => PermissionSeederGenerator::class,
        'factory' => FactoryGenerator::class,
        'test' => TestGenerator::class,
        'route' => RouteGenerator::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Stub Overrides
    |--------------------------------------------------------------------------
    | Publish stubs to your project and customize them. MarghineGen will use
    | your stubs instead of the package defaults.
    |
    | Run: php artisan marghineGen:stubs
    */
    'stubs_path' => base_path('stubs/marghineGen'),

    /*
    |--------------------------------------------------------------------------
    | Field Type Mappings
    |--------------------------------------------------------------------------
    | Maps YAML field types to Laravel migration column types.
    */
    'field_types' => [
        'string' => 'string',
        'text' => 'text',
        'longtext' => 'longText',
        'integer' => 'integer',
        'biginteger' => 'bigInteger',
        'float' => 'float',
        'double' => 'double',
        'decimal' => 'decimal',
        'boolean' => 'boolean',
        'date' => 'date',
        'datetime' => 'dateTime',
        'timestamp' => 'timestamp',
        'time' => 'time',
        'year' => 'year',
        'json' => 'json',
        'uuid' => 'uuid',
        'ulid' => 'ulid',
        'enum' => 'enum',
        'file' => 'string',   // stored as path
        'image' => 'string',   // stored as path
        'email' => 'string',
        'url' => 'string',
        'phone' => 'string',
        'password' => 'string',
        'money' => 'decimal',
    ],

    /*
    |--------------------------------------------------------------------------
    | Relationship Types
    |--------------------------------------------------------------------------
    | Supported Eloquent relationship types.
    */
    'relationship_types' => [
        'hasOne',
        'hasMany',
        'belongsTo',
        'belongsToMany',
        'hasManyThrough',
        'hasOneThrough',
        'morphOne',
        'morphMany',
        'morphTo',
        'morphToMany',
    ],

];
