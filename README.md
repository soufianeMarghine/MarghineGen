<div align="center">

```
 __  __                 _     _             ____            
|  \/  | __ _ _ __ __ _| |__ (_)_ __   ___ / ___| ___ _ __ 
| |\/| |/ _` | '__/ _` | '_ \| | '_ \ / _ \ |  _ / _ \ '_ \
| |  | | (_| | | | (_| | | | | | | | |  __/ |_| |  __/ | | |
|_|  |_|\__,_|_|  \__, |_| |_|_|_| |_|\___|\____|\___|_| |_|
                  |___/                                       
```

**Forge your Laravel applications from a YAML blueprint.**

![PHP](https://img.shields.io/badge/PHP-8.1%2B-blue?style=flat-square&logo=php)
![Laravel](https://img.shields.io/badge/Laravel-10%2F11-red?style=flat-square&logo=laravel)
![License](https://img.shields.io/badge/license-MIT-green?style=flat-square)
![Author](https://img.shields.io/badge/author-Soufiane%20Marghine-purple?style=flat-square)

*by [Marghine Labs](https://marghine-labs.dev)*

</div>

---

## What is MarghineGen?

**MarghineGen** is a Laravel developer tool that lets you model your entire application in a single **YAML blueprint file**, then generate a production-ready Laravel codebase from it — in one command.

Instead of manually creating models, migrations, controllers, form requests, services, API resources, policies, factories, seeders, and tests one by one, you **describe what you want** and MarghineGen builds it all for you.

```bash
php artisan marghineGen:generate schema.yml
```

That one command generates:

| File type | Location | What it does |
|---|---|---|
| **Model** | `app/Models/` | Eloquent model with relationships, casts, scopes, accessors |
| **Migration** | `database/migrations/` | Full schema with types, constraints, foreign keys |
| **Controller** | `app/Http/Controllers/Api/` | Thin REST controller using Service layer |
| **Service** | `app/Services/` | Business logic: index (filter/search/sort/paginate), store, update, delete |
| **FormRequest** | `app/Http/Requests/` | Store + Update requests with validation rules |
| **API Resource** | `app/Http/Resources/` | JSON transformation layer |
| **Policy** | `app/Policies/` | Authorization logic |
| **Factory** | `database/factories/` | Faker-powered model factory |
| **Seeder** | `database/seeders/` | Database seeder |
| **Test** | `tests/Feature/` | Feature tests for all 5 CRUD endpoints |
| **Routes** | `routes/api.php` | Full API route file with auth middleware |

---

## Why MarghineGen?

> ✦ **Speed** — go from idea to running API in minutes, not hours  
> ✦ **Consistency** — every module follows the same clean architecture  
> ✦ **Flexibility** — customize any stub, or add your own generators  
> ✦ **Transparency** — you own the generated code, no magic at runtime  
> ✦ **DX-first** — the YAML schema is designed to be *human-readable*

---

## Installation

```bash
composer require marghine-labs/marghinegen --dev
```

Publish the config (optional):

```bash
php artisan vendor:publish --tag=marghineGen-config
```

---

## Quick Start

### 1. Create a starter schema

```bash
php artisan marghineGen:init "My Application"
# Creates: schema.yml
```

### 2. Define your modules

```yaml
# schema.yml

project:
  name: "Task Management System"
  namespace: App
  database: mysql

settings:
  api:
    enabled: true
    prefix: "api/v1"
  auth:
    driver: sanctum
    guard: web
  permissions:
    guard: web
    teams_enabled: false
    team_id: null

modules:

  - name: Project
    table: projects
    soft_deletes: true
    fields:
      - name: name
        type: string
        length: 255
        validation: "required|string|max:255"
        searchable: true
        sortable: true

      - name: status
        type: enum
        values: [planning, active, completed, cancelled]
        default: planning
        validation: "required|in:planning,active,completed,cancelled"

      - name: due_date
        type: date
        nullable: true
        validation: "nullable|date"

      - name: budget
        type: decimal
        precision: 12
        scale: 2
        nullable: true

    relationships:
      - type: belongsTo
        model: User
        foreign_key: owner_id
        name: owner

      - type: hasMany
        model: Task

      - type: belongsToMany
        model: User
        pivot_table: project_members
        pivot_fields: [role, joined_at]
        name: members

    computations:
      - name: completion_rate
        type: accessor
        formula: |
          $total = $this->tasks()->count();
          if ($total === 0) return 0;
          return round(($this->tasks()->where('status', 'completed')->count() / $total) * 100, 1);

      - name: is_overdue
        type: accessor
        formula: |
          return $this->due_date && $this->due_date->isPast() && $this->status !== 'completed';

    scopes:
      - name: active
        query: "where('status', 'active')"
      - name: forUser
        params: [userId]
        query: "whereHas('members', fn($q) => $q->where('user_id', $userId))"

    permissions:
      super_roles: [super_admin]
      matrix:
        viewAny: [authenticated]
        view: [authenticated]
        create: [role:admin]
        update: [owner_or_tenant, role:admin]
        delete: [role:admin]
```

### 3. Validate your blueprint

```bash
php artisan marghineGen:validate schema.yml

  ✓ Blueprint is valid!
  Project : Task Management System
  Modules : 2
```

### 4. Generate

```bash
php artisan marghineGen:generate schema.yml
```

```
    _                   _____
   | |    __ _ _ __ __ _|  ___|__  _ __ __ _  ___
   ...
  by Marghine Labs · github.com/marghine-labs/marghineGen

  Parsing blueprint: schema.yml

  [ Project ]
    ✓ app/Models/Project.php                        (created)
    ✓ database/migrations/..._create_projects_table.php  (created)
    ✓ app/Http/Controllers/Api/ProjectController.php    (created)
    ✓ app/Services/ProjectService.php               (created)
    ✓ app/Http/Requests/StoreProjectRequest.php     (created)
    ✓ app/Http/Requests/UpdateProjectRequest.php    (created)
    ✓ app/Http/Resources/ProjectResource.php        (created)
    ✓ app/Policies/ProjectPolicy.php                (created)
    ✓ database/factories/ProjectFactory.php         (created)
    ✓ database/seeders/ProjectSeeder.php            (created)
    ✓ tests/Feature/ProjectTest.php                 (created)

  [ Task ]
    ✓ app/Models/Task.php                           (created)
    ✓ ...

    ✓ routes/api.php                                (routes)

  ✦ Done! Generated 23 files.
```

---

## YAML Schema Reference

### `project`

```yaml
project:
  name: string        # required — your application name
  description: string # optional
  namespace: App      # PHP namespace root (default: App)
  database: mysql     # mysql | pgsql | sqlite
```

### `settings`

```yaml
settings:
  api:
    enabled: true     # generate API routes (default: true)
    prefix: "api/v1"  # route prefix
    version: v1
  auth:
    driver: sanctum   # sanctum | passport | jwt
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
    permissions_seeders: true
    factories: true
    tests: true
    routes: true
```

### Module fields

```yaml
fields:
  - name: price           # required — snake_case column name
    type: decimal         # see Field Types table below
    precision: 10         # for decimal types
    scale: 2
    nullable: false
    unique: false
    default: null
    values: []            # required for enum
    validation: "required|numeric|min:0"   # explicit Laravel validation
    searchable: false     # include in search query
    sortable: false       # allow sort
    fillable: true        # include in $fillable
    hidden: false         # include in $hidden (e.g. password)
    cast: null            # override Eloquent cast
```

### Field types

| YAML type | Migration method | Eloquent cast |
|---|---|---|
| `string` | `string()` | — |
| `text` | `text()` | — |
| `integer` | `integer()` | `integer` |
| `decimal` | `decimal(p, s)` | `decimal:s` |
| `boolean` | `boolean()` | `boolean` |
| `date` | `date()` | `date` |
| `datetime` | `dateTime()` | `datetime` |
| `json` | `json()` | `array` |
| `uuid` | `uuid()` | — |
| `enum` | `enum(values)` | — |
| `email` | `string()` | — |
| `image` | `string()` (path) | — |
| `money` | `decimal(12,2)` | `decimal:2` |

### Relationship types

All Eloquent relationship types are supported:

```yaml
relationships:
  - type: hasOne | hasMany | belongsTo | belongsToMany
  - type: hasManyThrough | hasOneThrough
  - type: morphOne | morphMany | morphTo | morphToMany
```

For `belongsToMany`:
```yaml
  - type: belongsToMany
    model: Tag
    pivot_table: post_tag         # optional
    pivot_fields: [order, note]   # calls withPivot() + withTimestamps()
```

For `hasManyThrough`:
```yaml
  - type: hasManyThrough
    model: Comment
    through: Post
```

### Computations (Accessors)

```yaml
computations:
  - name: full_name           # attribute name (camelCase accessible)
    type: accessor
    formula: |
      return "{$this->first_name} {$this->last_name}";
```

Generates `getFullNameAttribute(): mixed` in the model.

### Local scopes

```yaml
scopes:
  - name: active
    query: "where('status', 'active')"

  - name: forUser
    params: [userId]
    query: "where('user_id', $userId)"
```

### Authorization permissions

```yaml
permissions:
  super_roles: [super_admin]
  matrix:
    viewAny: [authenticated]
    view: [authenticated]
    create: [role:admin]
    update: [owner_or_tenant, role:admin]
    delete: [role:admin]
```

---

## CLI Commands

| Command | Description |
|---|---|
| `marghineGen:init [name]` | Create a starter `schema.yml` |
| `marghineGen:validate schema.yml` | Validate schema without generating |
| `marghineGen:generate schema.yml` | Generate all files |
| `marghineGen:generate schema.yml --dry-run` | Preview files without writing |
| `marghineGen:generate schema.yml --force` | Overwrite existing files |
| `marghineGen:generate schema.yml --only=model,migration` | Run specific generators |
| `marghineGen:generate schema.yml --skip=tests,seeders` | Skip specific generators |
| `marghineGen:stubs` | Publish stubs for customization |
| `marghineGen:permissions:check [schema] [--strict]` | Validate Spatie guard/teams/runtime seeder alignment |

---

## Customizing Stubs

Every generated file is built from a stub template. Publish them:

```bash
php artisan marghineGen:stubs
```

This copies all stubs to `stubs/marghineGen/` in your project. Edit them freely — MarghineGen always checks your project stubs first before falling back to package defaults.

---

## Generated Code Quality

- **Controllers** are thin — no business logic
- **Services** handle all DB interactions with search, sort, and pagination built in
- **FormRequests** have auto-inferred or explicit validation rules
- **Policies** map directly to your YAML permissions
- **Factories** use smart field-name heuristics (e.g. `email` field → `fake()->safeEmail()`)
- **Tests** cover all 5 CRUD endpoints with auth scenarios
- **All generated code** is idiomatic, PSR-12 formatted, and human-readable

---

## Architecture

```
MarghineGen/
├── src/
│   ├── MarghineGen.php               ← Core engine (orchestration)
│   ├── MarghineGenServiceProvider.php
│   ├── GenerationResult.php
│   ├── GeneratedFile.php
│   ├── Facades/
│   │   └── MarghineGen.php
│   ├── Console/Commands/
│   │   ├── GenerateCommand.php     ← php artisan marghineGen:generate
│   │   ├── ValidateCommand.php
│   │   ├── InitCommand.php
│   │   ├── PublishStubsCommand.php
│   │   └── PermissionsCheckCommand.php
│   ├── Parsers/
│   │   ├── YamlParser.php          ← YAML → normalized PHP array
│   │   └── SchemaValidator.php     ← Validates structure & semantics
│   ├── Resolvers/
│   │   ├── FieldTypeResolver.php   ← type → migration method, cast, faker
│   │   ├── RelationshipResolver.php← builds Eloquent relationship methods
│   │   └── ValidationRuleResolver.php ← infers Laravel validation rules
│   ├── Generators/
│   │   ├── BaseGenerator.php       ← Template Method base class
│   │   ├── ModelGenerator.php
│   │   ├── MigrationGenerator.php
│   │   ├── ControllerGenerator.php
│   │   ├── ServiceGenerator.php
│   │   ├── RequestGenerator.php
│   │   ├── ResourceGenerator.php
│   │   ├── PolicyGenerator.php
│   │   ├── FactoryGenerator.php
│   │   ├── SeederGenerator.php
│   │   ├── PermissionSeederGenerator.php
│   │   ├── TestGenerator.php
│   │   └── RouteGenerator.php│   └── Exceptions/
│       ├── SchemaValidationException.php
│       └── GenerationException.php
├── stubs/                          ← Customizable stub templates
│   ├── model.stub
│   ├── migration.stub
│   ├── controller.api.stub
│   ├── service.stub
│   ├── request.stub
│   ├── resource.stub
│   ├── policy.stub
│   ├── factory.stub
│   ├── seeder.stub
│   └── test.stub
├── examples/
│   ├── task-management.yml         ← Full Task management system
│   ├── inventory-management.yml    ← Full Inventory management system
│   └── hr-management.yml           ← Full HR management system
├── config/
│   └── marghineGen.php
└── tests/
    ├── Unit/
    │   ├── ParserTest.php
    │   └── ResolverTest.php
    └── TestCase.php
```

---

## Design Patterns Used

| Pattern | Where |
|---|---|
| **Template Method** | `BaseGenerator` defines the pipeline; subclasses override `buildContent()` |
| **Strategy** | Each generator is a standalone strategy for a file type |
| **Pipeline** | Schema → Parse → Validate → Generate → Write |
| **Facade** | `MarghineGen` facade for clean DI/IoC access |
| **Service Provider** | Standard Laravel package integration |

---

## Example Schemas

Three complete real-world blueprints are included in `examples/`:

| Schema | Modules | Relationships |
|---|---|---|
| `task-management.yml` | Project, Task, Comment, Tag, Member | hasMany, belongsTo, belongsToMany, hasManyThrough |
| `inventory-management.yml` | Product, Category, Supplier, Stock, PurchaseOrder, PurchaseOrderItem | Full supply chain |
| `hr-management.yml` | Employee, Department, LeaveRequest, PayrollRecord, PerformanceReview | Full HR domain |

---

## Running Tests

```bash
composer test
```

---

## License

MIT — open source, free to use in personal and commercial projects.

---

<div align="center">

Built with ❤️ by **Soufiane Marghine**  
[marghine-labs.dev](https://marghine-labs.dev) · [GitHub @marghine-labs](https://github.com/marghine-labs)

*MarghineGen — by Marghine Labs*

</div>
