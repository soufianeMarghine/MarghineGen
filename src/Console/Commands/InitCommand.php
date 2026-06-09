<?php

namespace MarghineILabs\MarghineGen\Console\Commands;

use Illuminate\Console\Command;

/**
 * php artisan marghineGen:init [name]
 * Scaffold a starter YAML blueprint in the current directory.
 */
class InitCommand extends Command
{
    protected $signature = 'marghineGen:init
                            {name? : Project name (used in the generated schema)}
                            {--output= : Output file path (default: schema.yml)}';

    protected $description = 'Create a starter MarghineGen YAML blueprint in your project';

    public function handle(): int
    {
        $name = $this->argument('name') ?? $this->ask('Project name', 'My Application');
        $output = $this->option('output') ?? base_path('schema.yml');

        if (file_exists($output) && ! $this->confirm("File <comment>{$output}</comment> already exists. Overwrite?")) {
            $this->info('Aborted.');

            return self::SUCCESS;
        }

        $stub = $this->getStarterSchema($name);
        file_put_contents($output, $stub);

        $this->line("\n  <fg=green>✓</> Starter blueprint created: <comment>{$output}</comment>");
        $this->line("  Edit the file, then run: <comment>php artisan marghineGen:generate schema.yml</comment>\n");

        return self::SUCCESS;
    }

    protected function getStarterSchema(string $name): string
    {
        return <<<YAML
# ╔══════════════════════════════════════════════════════════════════════════╗
# ║           MarghineGen Blueprint  ·  by Marghine Labs                      ║
# ║  Docs: https://github.com/marghine-labs/marghineGen                       ║
# ╚══════════════════════════════════════════════════════════════════════════╝

project:
  name: "{$name}"
  description: "Generated with MarghineGen by Marghine Labs"
  namespace: App
  database: mysql

settings:
  api:
    enabled: true
    prefix: "api/v1"
    version: v1
  auth:
    driver: sanctum        # sanctum | passport | jwt
    guard: web
  permissions:
    guard: web
    teams_enabled: false
    team_id: null
  generate:
    models: true
    migrations: true
    controllers: true
    services: true
    requests: true
    resources: true
    policies: true
    seeders: true
    factories: true
    tests: true
    routes: true

# ──────────────────────────────────────────────────────────────────────────
# Define your modules (one per domain entity / database table)
# ──────────────────────────────────────────────────────────────────────────
modules:

  - name: Category
    table: categories
    fields:
      - name: name
        type: string
        length: 100
        nullable: false
        validation: "required|string|max:100"
        searchable: true
      - name: slug
        type: string
        length: 120
        unique: true
        validation: "required|string|unique:categories,slug"
      - name: description
        type: text
        nullable: true
    relationships:
      - type: hasMany
        model: Product
    scopes:
      - name: active
        query: "where('is_active', true)"

  - name: Product
    table: products
    fields:
      - name: name
        type: string
        length: 255
        nullable: false
        validation: "required|string|max:255"
        searchable: true
        sortable: true
      - name: sku
        type: string
        length: 50
        unique: true
        validation: "required|string|unique:products,sku"
      - name: price
        type: decimal
        precision: 10
        scale: 2
        validation: "required|numeric|min:0"
      - name: stock_quantity
        type: integer
        default: 0
        validation: "required|integer|min:0"
      - name: description
        type: text
        nullable: true
      - name: status
        type: enum
        values: [active, inactive, archived]
        default: active
        validation: "required|in:active,inactive,archived"
    relationships:
      - type: belongsTo
        model: Category
        foreign_key: category_id
      - type: hasMany
        model: OrderItem
    computations:
      - name: total_value
        type: accessor
        formula: |
          return \$this->price * \$this->stock_quantity;
      - name: is_low_stock
        type: accessor
        formula: |
          return \$this->stock_quantity < 10;
    scopes:
      - name: active
        query: "where('status', 'active')"
      - name: lowStock
        params: [threshold]
        query: "where('stock_quantity', '<', \$threshold)"
    permissions:
      - action: viewAny
        check: authenticated
      - action: view
        check: authenticated
      - action: create
        check: "role:admin"
      - action: update
        check: "role:admin"
      - action: delete
        check: "role:admin"
YAML;
    }
}
