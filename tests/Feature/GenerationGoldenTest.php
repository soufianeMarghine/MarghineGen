<?php

use MarghineILabs\MarghineGen\MarghineGen;

function goldenSchemaYaml(): string
{
    return <<<'YAML'
project:
  name: "Golden Test App"
  namespace: App
settings:
  api:
    enabled: true
    prefix: "api/v1"
  auth:
    driver: sanctum
    guard: web
  permissions:
    guard: web
    teams_enabled: true
    team_id: 1
modules:
  - name: Order
    table: orders
    fields:
      - name: tenant_id
        type: integer
      - name: user_id
        type: integer
      - name: status
        type: enum
        values: [draft, approved, cancelled]
      - name: total
        type: decimal
        precision: 10
        scale: 2
        searchable: true
        sortable: true
      - name: ordered_at
        type: date
        sortable: true
    relationships:
      - type: belongsTo
        model: User
        foreign_key: user_id
    permissions:
      super_roles: [super_admin]
      matrix:
        viewAny: [authenticated]
        view: [authenticated]
        create: [role:admin]
        update: [owner_or_tenant, role:admin]
        delete: [role:admin]
    workflow:
      enabled: true
      status_field: status
      states: [draft, approved, cancelled]
      initial: draft
      transitions:
        - from: draft
          to: approved
        - from: draft
          to: cancelled
        - from: approved
          to: cancelled
    tenancy:
      enabled: true
      field: tenant_id
      owner_column: tenant_id
    audit:
      enabled: true
      channel: stack
      events: [created, updated, deleted]
YAML;
}

function normalizeEol(string $content): string
{
    return str_replace("\r\n", "\n", trim($content));
}

function createGoldenWorkspace(): array
{
    $workspace = sys_get_temp_dir().'/marghinegen-golden-'.uniqid('', true);
    mkdir($workspace, 0777, true);

    $schemaPath = $workspace.'/schema.yml';
    file_put_contents($schemaPath, goldenSchemaYaml());

    return [$workspace, $schemaPath];
}

test('generated outputs match golden fixtures', function () {
    [$workspace, $schemaPath] = createGoldenWorkspace();

    $generator = new MarghineGen(['output_path' => $workspace]);
    $generator->generate($schemaPath, ['force' => true]);

    $pairs = [
        [$workspace.'/app/Models/Order.php', dirname(__DIR__).'/Fixtures/Golden/Order.model.php'],
        [$workspace.'/app/Services/OrderService.php', dirname(__DIR__).'/Fixtures/Golden/Order.service.php'],
        [$workspace.'/app/Policies/OrderPolicy.php', dirname(__DIR__).'/Fixtures/Golden/Order.policy.php'],
        [$workspace.'/app/Http/Controllers/Api/OrderController.php', dirname(__DIR__).'/Fixtures/Golden/Order.controller.php'],
        [$workspace.'/database/seeders/OrderSeeder.php', dirname(__DIR__).'/Fixtures/Golden/Order.seeder.php'],
        [$workspace.'/database/seeders/PermissionsSeeder.php', dirname(__DIR__).'/Fixtures/Golden/PermissionsSeeder.php'],
        [$workspace.'/database/seeders/DatabaseSeeder.php', dirname(__DIR__).'/Fixtures/Golden/DatabaseSeeder.php'],
    ];

    foreach ($pairs as [$actualPath, $expectedPath]) {
        $actual = file_get_contents($actualPath);
        $expected = file_get_contents($expectedPath);

        expect($actual)->not->toBeFalse();
        expect($expected)->not->toBeFalse();
        expect(normalizeEol((string) $actual))->toBe(normalizeEol((string) $expected));
    }
});

test('force regeneration preserves custom blocks', function () {
    [$workspace, $schemaPath] = createGoldenWorkspace();

    $generator = new MarghineGen(['output_path' => $workspace]);
    $generator->generate($schemaPath, ['force' => true]);

    $servicePath = $workspace.'/app/Services/OrderService.php';
    $service = file_get_contents($servicePath);
    expect($service)->not->toBeFalse();

    $updatedService = str_replace(
        '// Add custom service methods here. This block is preserved on --force regeneration.',
        "// Add custom service methods here. This block is preserved on --force regeneration.\n    public function customDomainRule(): bool\n    {\n        return true;\n    }",
        (string) $service,
    );

    file_put_contents($servicePath, $updatedService);

    $generator->generate($schemaPath, ['force' => true]);

    $regeneratedService = file_get_contents($servicePath);

    expect((string) $regeneratedService)->toContain('public function customDomainRule(): bool');
});
