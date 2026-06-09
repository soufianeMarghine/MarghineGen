# SchemaNexa 5-Minute Speaking Script

## 0:00 - 0:30 | Intro
Hello, my name is Soufiane Marghine. I am a full-stack developer and the founder of Marqentra Labs.

Today I want to present SchemaNexa, a blueprint-driven Laravel architecture generator I built to speed up the delivery of management systems while keeping clean structure.

---

## 0:30 - 1:10 | The Problem
In Laravel projects, we often rebuild the same foundation: models, migrations, requests, resources, controllers, policies, tests, and routes.

That repetition causes three problems:
1. It wastes delivery time.
2. Architecture quality becomes inconsistent.
3. Developers spend too much time on setup instead of business logic.

---

## 1:10 - 1:55 | The Solution
SchemaNexa starts from a YAML blueprint.

In that blueprint, I define modules, fields, relationships, validation rules, computed logic, scopes, and permissions.

Then I run one command:

```bash
php artisan MarghineGen:generate schema.yml --force
```

SchemaNexa converts that model into a structured Laravel module stack.

---

## 1:55 - 2:40 | What It Generates
For each module, SchemaNexa generates:
- an Eloquent model,
- a migration,
- an API controller,
- a service class,
- store and update requests,
- a resource,
- a policy,
- a factory,
- a seeder,
- a feature test,
- and API routes.

The important point is that the output is plain Laravel code. It is readable, editable, and not locked behind a hidden runtime layer.

---

## 2:40 - 3:25 | Architecture And Workflow
Internally, the package follows a clear pipeline:
1. Parse the YAML blueprint.
2. Validate the schema.
3. Resolve field, relationship, and validation rules.
4. Run specialized generators for each artifact.
5. Write the files into the Laravel app.

Architecturally, I used patterns like Pipeline, Strategy, and Template Method so the package stays modular and maintainable.

---

## 3:25 - 4:15 | Real Validation
I did not stop at package-level tests.

I validated SchemaNexa in a fresh Laravel 12 sandbox by generating real `Category` and `Product` modules from YAML, registering routes, and running CRUD feature tests.

The final result was:
1. 21 files generated
2. 10 feature tests passed
3. 12 assertions passed
4. Exit code 0

That means the workflow works end to end inside a real Laravel application.

---

## 4:15 - 4:45 | Why It Matters
SchemaNexa is useful for freelancers, agencies, and teams building admin and management platforms.

It reduces boilerplate, standardizes architecture, and lets developers move faster while keeping clean separation of concerns.

This project represents how I approach engineering: architecture should improve delivery speed, not slow it down.

---

## 4:45 - 5:00 | Closing
SchemaNexa is my flagship developer tool under Marqentra Labs.

One sentence that summarizes it well is:
From blueprint to Laravel architecture.

Thank you.
