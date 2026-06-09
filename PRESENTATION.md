# SchemaNexa Presentation

## Slide 1 - Title
**SchemaNexa**
Blueprint-driven Laravel architecture for management systems

Soufiane Marghine
Full-Stack Developer
Founder of Marqentra Labs

Speaker note:
SchemaNexa is my architecture-driven Laravel generator. It turns a business model written in YAML into a clean Laravel codebase for real management applications.

---

## Slide 2 - Personal Positioning
### Why I built this
- I wanted to move from building apps manually to engineering repeatable architecture.
- Most admin and management systems share the same structural layers.
- The real challenge is not writing CRUD repeatedly; it is keeping speed and code quality at the same time.

Speaker note:
This project reflects how I think as an engineer: build systems that scale delivery, not just single applications.

---

## Slide 3 - The Problem
### What slows Laravel projects down
- Every new project starts with the same boilerplate.
- Models, migrations, requests, resources, policies, routes, and tests are rewritten again and again.
- Under deadline pressure, architecture quality becomes inconsistent.
- Business logic gets mixed into controllers too early.

Speaker note:
When teams repeat setup manually, they waste time and introduce inconsistency before real product work even starts.

---

## Slide 4 - The Core Idea
### Model once, generate the stack
- Describe the application in one YAML blueprint.
- Define modules, fields, relationships, computations, scopes, and permissions.
- Run one Artisan command.
- Get readable Laravel code you fully own.

Command:
```bash
php artisan MarghineGen:generate schema.yml --force
```

Speaker note:
SchemaNexa does not hide your application behind a runtime engine. It generates standard Laravel code that you can review, extend, and maintain normally.

---

## Slide 5 - Input Blueprint
### Example of the modeling layer
```yaml
- name: Product
  table: products
  fields:
    - name: name
      type: string
      validation: "required|string|max:255"
    - name: price
      type: decimal
      precision: 10
      scale: 2
  relationships:
    - type: belongsTo
      model: Category
      foreign_key: category_id
  computations:
    - name: total_value
      type: accessor
      formula: |
        return $this->price * $this->stock_quantity;
```

Speaker note:
The blueprint captures structure and behavior in one place. That becomes the source of truth for generation.

---

## Slide 6 - What SchemaNexa Generates
### Output per module
- Eloquent model with fillable fields, casts, relationships, scopes, and accessors
- Migration with field definitions, defaults, enums, and foreign keys
- API controller with REST endpoints
- Service class for business logic
- Store and update FormRequest validation
- API resource for response shaping
- Policy, factory, seeder, feature test, and routes

Speaker note:
Each module becomes a full Laravel slice, not just a model and migration.

---

## Slide 7 - Internal Architecture
### How the package is organized
- Core engine: `src/MarghineGen.php`
- Parser layer: YAML parser and schema validator
- Resolver layer: field, relationship, and validation resolvers
- Generator layer: specialized generators for each file type
- Stub layer: reusable templates in `stubs/`
- Console layer: init, validate, generate, and publish commands

Patterns used:
- Pipeline
- Strategy
- Template Method
- Service Provider + Facade integration

Speaker note:
The package is modular by design, so each responsibility stays isolated and testable.

---

## Slide 8 - Workflow
### End-to-end generation flow
1. Create or edit `schema.yml`
2. Run `php artisan MarghineGen:validate schema.yml`
3. Run `php artisan MarghineGen:generate schema.yml --force`
4. Review generated files inside the Laravel app
5. Run application tests
6. Extend business-specific logic where needed

Speaker note:
This workflow gives structure first, then code generation, then verification. It reduces setup time without removing engineering control.

---

## Slide 9 - Runtime Flow In The Generated App
### What happens after generation
1. Generated routes expose the API resources
2. Controllers stay thin and delegate to services
3. FormRequests validate incoming payloads
4. Services handle persistence and query logic
5. Models carry relationships, scopes, and computed accessors
6. Resources shape the JSON response
7. Feature tests verify CRUD behavior

Speaker note:
This is important: SchemaNexa generates architecture, not only files. The output enforces clean separation of concerns.

---

## Slide 10 - Real Validation
### Proof that it works in a real Laravel app
- I tested SchemaNexa inside a fresh Laravel 12 sandbox.
- I generated `Category` and `Product` modules from YAML.
- The generated code compiled and routes were registered.
- Real feature tests passed for list, create, view, update, and delete.

Validated result:
- 21 generated files
- 10 passing feature tests
- 12 assertions
- Exit code: 0

Speaker note:
This was not only a package-level test. I ran the generated code inside a clean Laravel application to confirm the workflow end to end.

---

## Slide 11 - Engineering Decisions
### What I fixed to make the workflow reliable
- Laravel 12 API route registration handling
- PHPUnit-compatible generated tests
- Better migration regeneration behavior
- `HasFactory` support in generated models
- Proper validation for belongsTo foreign keys
- Better nullable update validation rules
- More stable service and resource flow after updates

Speaker note:
This shows the project was hardened through real testing, not only designed on paper.

---

## Slide 12 - Business Value
### Why this matters
- Faster delivery of management platforms
- Cleaner architecture by default
- Lower boilerplate cost for agencies and freelancers
- Easier onboarding for teams
- Plain Laravel output with no lock-in

Use cases:
- ERP-style back offices
- HR systems
- Inventory tools
- Project and task management
- Internal admin platforms

---

## Slide 13 - Personal Brand
### Built by Soufiane Marghine
- Full-Stack Developer focused on Laravel architecture
- Building developer tools under **Marqentra Labs**
- SchemaNexa is my flagship portfolio project for code generation and delivery acceleration

Suggested headline:
**I build Laravel systems and developer tools that turn architecture into delivery speed.**

---

## Slide 14 - Roadmap
### Next evolution of SchemaNexa
- Smarter pluralization and naming rules
- More advanced relationship coverage
- OpenAPI generation
- Frontend scaffolding options
- Multi-tenant blueprint support
- Visual blueprint designer

Speaker note:
The current value is already clear, but the roadmap shows that this can evolve from a package into a full platform.

---

## Slide 15 - Closing
**SchemaNexa**
From blueprint to Laravel architecture.

Created by Soufiane Marghine
Marqentra Labs

Call to action:
If you build management systems with Laravel, this is the kind of tooling that can turn repeated setup into a repeatable engineering workflow.
