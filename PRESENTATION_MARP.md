---
marp: true
theme: default
paginate: true
title: SchemaNexa
author: Soufiane Marghine
description: Blueprint-driven Laravel architecture for management systems
---

# SchemaNexa
## Blueprint-driven Laravel architecture for management systems

Soufiane Marghine  
Full-Stack Developer  
Marqentra Labs

---

# Why I Built It
- Laravel delivery still starts with repeated setup
- Boilerplate slows down real product work
- Clean architecture should be repeatable, not manual
- I wanted a system that converts modeling into code

---

# The Problem
- Models, migrations, requests, resources, policies, tests, and routes are recreated in every project
- Architecture quality changes from one project to another
- Teams spend time wiring structure instead of building business logic

---

# The Idea
Model once. Generate the Laravel stack.

```bash
php artisan MarghineGen:generate schema.yml --force
```

SchemaNexa turns a YAML blueprint into a readable Laravel codebase.

---

# Blueprint Example
```yaml
- name: Product
  table: products
  fields:
    - name: name
      type: string
      validation: "required|string|max:255"
    - name: price
      type: decimal
  relationships:
    - type: belongsTo
      model: Category
      foreign_key: category_id
```

---

# What It Generates
- Model
- Migration
- API Controller
- Service
- Store and Update Requests
- API Resource
- Policy
- Factory and Seeder
- Feature Test
- API Routes

---

# Architecture
- Core engine: `src/MarghineGen.php`
- Parsers: YAML parser, schema validator
- Resolvers: field, relationship, validation
- Generators: one generator per artifact
- Stubs: reusable templates
- Console commands: init, validate, generate

Patterns:
- Pipeline
- Strategy
- Template Method

---

# Workflow
1. Model the app in `schema.yml`
2. Validate the schema
3. Generate the code
4. Review the generated files
5. Run the Laravel tests
6. Extend project-specific logic

---

# Generated Runtime Flow
1. Routes expose API resources
2. Controllers delegate to services
3. FormRequests validate payloads
4. Services handle persistence
5. Models hold relations and accessors
6. Resources format JSON responses
7. Feature tests verify CRUD behavior

---

# Real Validation
- Tested in a fresh Laravel 12 sandbox
- Generated `Category` and `Product`
- Routes registered successfully
- CRUD feature tests passed

Result:
- 21 files generated
- 10 tests passed
- 12 assertions
- Exit code 0

---

# Engineering Hardening
- Laravel 12 route registration support
- PHPUnit-compatible generated tests
- Better regeneration behavior for migrations
- `HasFactory` support in generated models
- Validation rules for belongsTo foreign keys
- Better nullable update validation

---

# Why It Matters
- Faster project bootstrap
- Cleaner architecture by default
- Lower delivery cost
- Better consistency across teams
- No runtime lock-in: generated code is plain Laravel

---

# Use Cases
- Admin panels
- HR systems
- Inventory systems
- Task and project management
- Internal business tools

---

# About Me
## Soufiane Marghine
- Full-Stack Developer
- Laravel architecture and product engineering focus
- Founder of Marqentra Labs

Brand statement:
I build Laravel systems and developer tools that turn architecture into delivery speed.

---

# Roadmap
- Smarter naming and pluralization
- More advanced relationship support
- OpenAPI generation
- Frontend scaffolding options
- Multi-tenant blueprint support
- Visual schema designer

---

# SchemaNexa
## From blueprint to Laravel architecture

Soufiane Marghine  
Marqentra Labs  
Blueprint-driven Laravel tooling prototype
