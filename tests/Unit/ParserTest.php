<?php

use MarghineILabs\MarghineGen\Parsers\SchemaValidator;
use MarghineILabs\MarghineGen\Parsers\YamlParser;

// ── YamlParser ────────────────────────────────────────────────────────────────

test('parses a minimal valid schema', function () {
    $yaml = <<<'YAML'
project:
  name: "Test App"
modules:
  - name: Product
    fields:
      - name: title
        type: string
YAML;
    $parser = new YamlParser;
    $schema = $parser->parseString($yaml);

    expect($schema['project']['name'])->toBe('Test App')
        ->and($schema['modules'])->toHaveCount(1)
        ->and($schema['modules'][0]['name'])->toBe('Product');
});

test('normalizes defaults for missing settings', function () {
    $parser = new YamlParser;
    $schema = $parser->parseString("project:\n  name: X\nmodules: []");

    expect($schema['settings']['api']['enabled'])->toBeTrue()
        ->and($schema['settings']['api']['prefix'])->toBe('api/v1')
        ->and($schema['settings']['auth']['driver'])->toBe('sanctum')
        ->and($schema['settings']['auth']['guard'])->toBe('web')
        ->and($schema['settings']['permissions']['guard'])->toBe('web')
        ->and($schema['settings']['permissions']['teams_enabled'])->toBeFalse();
});

test('infers table name from model name', function () {
    $parser = new YamlParser;
    $yaml = "project:\n  name: X\nmodules:\n  - name: ProductCategory\n    fields: []";
    $schema = $parser->parseString($yaml);

    expect($schema['modules'][0]['table'])->toBe('product_categories');
});

test('normalizes field defaults', function () {
    $parser = new YamlParser;
    $yaml = <<<'YAML'
project:
  name: Test
modules:
  - name: Item
    fields:
      - name: price
        type: decimal
YAML;
    $schema = $parser->parseString($yaml);
    $field = $schema['modules'][0]['fields'][0];

    expect($field['nullable'])->toBeFalse()
        ->and($field['unique'])->toBeFalse()
        ->and($field['fillable'])->toBeTrue()
        ->and($field['hidden'])->toBeFalse();
});

// ── SchemaValidator ───────────────────────────────────────────────────────────

test('reports no errors for a valid schema', function () {
    $parser = new YamlParser;
    $validator = new SchemaValidator;

    $schema = $parser->parseString(<<<'YAML'
project:
  name: "Good App"
modules:
  - name: Widget
    fields:
      - name: label
        type: string
YAML);

    expect($validator->validate($schema))->toBeEmpty();
});

test('returns error when project name is missing', function () {
    $validator = new SchemaValidator;
    $errors = $validator->validate(['project' => [], 'modules' => [['name' => 'X', 'fields' => []]]]);

    expect($errors)->toContain('project.name is required.');
});

test('returns error when modules list is empty', function () {
    $parser = new YamlParser;
    $validator = new SchemaValidator;
    $schema = $parser->parseString("project:\n  name: App\nmodules: []");

    expect($validator->validate($schema))
        ->toContain("At least one module must be defined under 'modules:'.");
});

test('returns error for non-PascalCase model name', function () {
    $parser = new YamlParser;
    $validator = new SchemaValidator;
    $schema = $parser->parseString(<<<'YAML'
project:
  name: Test
modules:
  - name: my_product
    fields:
      - name: title
        type: string
YAML);
    $errors = $validator->validate($schema);
    expect(implode(' ', $errors))->toContain('PascalCase');
});

test('returns error for unknown field type', function () {
    $parser = new YamlParser;
    $validator = new SchemaValidator;
    $schema = $parser->parseString(<<<'YAML'
project:
  name: Test
modules:
  - name: Product
    fields:
      - name: title
        type: notatype
YAML);
    $errors = $validator->validate($schema);
    expect(implode(' ', $errors))->toContain('notatype');
});

test('returns error for enum without values', function () {
    $parser = new YamlParser;
    $validator = new SchemaValidator;
    $schema = $parser->parseString(<<<'YAML'
project:
  name: Test
modules:
  - name: Product
    fields:
      - name: status
        type: enum
YAML);
    $errors = $validator->validate($schema);
    expect(implode(' ', $errors))->toContain('enum');
});

test('returns error for reserved field names', function () {
    $parser = new YamlParser;
    $validator = new SchemaValidator;
    $schema = $parser->parseString(<<<'YAML'
project:
  name: Test
modules:
  - name: Product
    fields:
      - name: id
        type: integer
YAML);
    $errors = $validator->validate($schema);
    expect(implode(' ', $errors))->toContain('reserved');
});

test('returns error for hasManyThrough without through model', function () {
    $parser = new YamlParser;
    $validator = new SchemaValidator;
    $schema = $parser->parseString(<<<'YAML'
project:
  name: Test
modules:
  - name: Project
    fields:
      - name: title
        type: string
    relationships:
      - type: hasManyThrough
        model: User
YAML);
    $errors = $validator->validate($schema);
    expect(implode(' ', $errors))->toContain('through');
});

test('normalizes permission matrix workflow tenancy and audit blocks', function () {
    $parser = new YamlParser;
    $schema = $parser->parseString(<<<'YAML'
project:
  name: Test
modules:
  - name: Order
    fields:
      - name: status
        type: enum
        values: [draft, approved]
      - name: tenant_id
        type: integer
    permissions:
      super_roles: [super_admin]
      matrix:
        viewAny: [authenticated]
        update: [owner, role:admin]
    workflow:
      states: [draft, approved]
      transitions:
        - from: draft
          to: approved
    tenancy:
      enabled: true
      field: tenant_id
      owner_column: tenant_id
    audit:
      enabled: true
      channel: stack
      events: [created, updated]
YAML);

    $module = $schema['modules'][0];

    expect($module['permissions']['super_roles'])->toBe(['super_admin'])
        ->and($module['permissions']['rules'][1]['checks'])->toBe(['owner', 'role:admin'])
        ->and($module['workflow']['enabled'])->toBeTrue()
        ->and($module['workflow']['initial'])->toBe('draft')
        ->and($module['tenancy']['enabled'])->toBeTrue()
        ->and($module['audit']['events'])->toBe(['created', 'updated']);
});

test('returns error when workflow status field is missing from fields', function () {
    $parser = new YamlParser;
    $validator = new SchemaValidator;

    $schema = $parser->parseString(<<<'YAML'
project:
  name: Test
modules:
  - name: Ticket
    fields:
      - name: title
        type: string
    workflow:
      enabled: true
      status_field: status
      states: [open, closed]
      initial: open
      transitions:
        - from: open
          to: closed
YAML);

    $errors = $validator->validate($schema);

    expect(implode(' ', $errors))->toContain('status_field');
});

test('returns error when tenancy field is missing from fields', function () {
    $parser = new YamlParser;
    $validator = new SchemaValidator;

    $schema = $parser->parseString(<<<'YAML'
project:
  name: Test
modules:
  - name: Invoice
    fields:
      - name: amount
        type: decimal
    tenancy:
      enabled: true
      field: tenant_id
YAML);

    $errors = $validator->validate($schema);

    expect(implode(' ', $errors))->toContain('tenancy field');
});
