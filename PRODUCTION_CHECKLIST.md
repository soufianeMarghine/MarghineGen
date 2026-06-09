# MarghineGen Production Checklist

## Goal
Promote MarghineGen from release candidate to production-ready package.

## Definition of Done
- CI passes on every PR and push.
- Unit + integration tests pass.
- Static analysis has no high-severity issues.
- Security review actions completed.
- Versioned release with changelog published.

---

## 1. Environment Baseline
- [ ] Confirm PHP 8.1+ and Composer.
- [ ] Install dependencies.
- [ ] Run initial test suite.

Commands:
```bash
cd C:\MarghineGen
composer install
composer test
```

---

## 2. Code Quality Gates
- [ ] Add Pint check in CI.
- [ ] Add PHPStan (or Psalm) with baseline.
- [ ] Fail CI on lint/static analysis/test failures.

Suggested commands:
```bash
composer require --dev phpstan/phpstan
vendor/bin/pint --test
vendor/bin/phpstan analyse src tests --level=7
composer test
```

Suggested `composer.json` scripts:
```json
{
  "scripts": {
    "lint": "vendor/bin/pint --test",
    "analyse": "vendor/bin/phpstan analyse src tests --level=7",
    "test": "vendor/bin/pest",
    "quality": [
      "@lint",
      "@analyse",
      "@test"
    ]
  }
}
```

---

## 3. Integration Testing (Real Laravel App)
- [ ] Create a disposable Laravel app for package verification.
- [ ] Install MarghineGen via path repository.
- [ ] Run `MarghineGen:init`, `validate`, and `generate`.
- [ ] Run generated app migrations/tests.

Commands (example):
```bash
# in a parent directory
composer create-project laravel/laravel MarghineGen-sandbox
cd MarghineGen-sandbox

# composer.json add path repo to C:/MarghineGen
composer config repositories.MarghineGen path C:/MarghineGen
composer require marghine-labs/MarghineGen:@dev

php artisan MarghineGen:init "Sandbox App"
php artisan MarghineGen:validate schema.yml
php artisan MarghineGen:generate schema.yml --force
php artisan test
```

---

## 4. Security and Auth Hardening
- [ ] Review generated policy defaults for least privilege.
- [ ] Ensure no broad `authenticated` checks in sensitive modules.
- [ ] Add guidance for role checks and ownership checks in docs.
- [ ] Validate generated requests for mass assignment safety.

Manual checks:
- `stubs/policy.stub`
- `stubs/request.stub`
- `src/Generators/PolicyGenerator.php`
- `src/Generators/RequestGenerator.php`

---

## 5. Backward Compatibility and Versioning
- [ ] Adopt SemVer policy.
- [ ] Add `CHANGELOG.md`.
- [ ] Tag releases (`v1.0.0`, `v1.0.1`, ...).
- [ ] Document migration notes for stub or schema changes.

Release flow:
```bash
git tag v1.0.0
git push origin v1.0.0
```

---

## 6. Documentation Readiness
- [ ] Keep `README.md` command examples executable.
- [ ] Add troubleshooting section (common schema mistakes).
- [ ] Add production caveats and best practices.
- [ ] Add architecture diagram image (optional but recommended).

---

## 7. Packaging and Publish Readiness
- [ ] Verify `composer.json` metadata and autoload.
- [ ] Verify service provider auto-discovery.
- [ ] Run a clean install test from GitHub URL.
- [ ] Publish to Packagist.

Validation commands:
```bash
composer validate
composer install --no-dev
```

---

## 8. Final Go/No-Go Gate
Ship only if all are true:
- [ ] `composer run quality` passes.
- [ ] Integration scenario passes in sandbox app.
- [ ] No blocker security findings.
- [ ] Release notes prepared.
- [ ] Version tag pushed.

---

## Recommended Immediate Next Sprint
1. Add PHPStan + CI workflow.
2. Add integration tests with a sandbox Laravel app.
3. Publish first tagged release `v1.0.0`.
