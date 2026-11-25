---
name: testing-conventions
description: Where a single new test/factory/seeder goes and how test fixtures are built in this repo (Feature tests, no per-model factories, direct Model::create helpers). Use when running php artisan make:test, make:factory, or make:seeder, or writing one targeted test. For adding tests to many files at once, see bulk-test-coverage instead.
---

### Tests live in tests/Feature, named after the Contract

Almost every test is a Feature test named after the `Contracts` interface it
exercises (`EditsAccountsTest` → `EditsAccounts`, `CreatesNewUsersTest` →
`CreatesNewUsers`), calling `app(SomeContract::class)->method(...)` directly
rather than going through HTTP/Livewire. `tests/Unit` is effectively unused
(just the stock `ExampleTest`) — generate new tests with
`php artisan make:test SomeContractTest` (no `--unit`) into `tests/Feature`,
matching the Contract's name, unless the test specifically exercises a
Livewire page/route (see `DashboardTest` for that shape) or a non-Contract
class (e.g. import strategies).

### Tests are written with Pest

The suite uses Pest (function syntax on top of PHPUnit). Write
`test('does something', function () { ... });` closures, not PHPUnit classes;
generate files with `php artisan make:test SomeContractTest --pest`.
`tests/Pest.php` extends `Tests\TestCase` for `Feature` and `Unit`, so
`$this->actingAs()`, `$this->get()`, `$this->skipUnlessFortifyHas()` etc. work
inside closures. Each file opts into the database with
`uses(RefreshDatabase::class);`. Prefer `expect(...)` for plain value
assertions and keep Laravel's `$this->assert*` helpers for HTTP/database checks.

### Fixtures: only User has a factory

`database/factories` only contains `UserFactory` (from the starter kit,
`User::factory()->create()`). `Account`, `Family`, `Transaction`,
`ScheduledTransaction`, and `PlannedTransaction` have no factories — tests
build them with small helper functions that call `Model::create([...])`
directly, declared at the top of the test file (see
`createFamily()`/`createAccount()` in `tests/Feature/EditsAccountsTest.php`).
Pest helper functions are global, so any test file that declares helpers
starts with its own `namespace Tests\Feature\<FileName>;` — otherwise two files
declaring `createFamily()` collide with "Cannot redeclare function". Follow
that pattern for new fixtures rather than running `make:factory` for these
models, unless a task specifically calls for reusable factories across many
test files.

### Browser (E2E) tests

Real-browser tests live in `tests/Browser` and use `pestphp/pest-plugin-browser`
(Playwright). See `docs/testes-e2e/README.md` for setup and the
`visit()`/`type()`/`press()`/`assertSee()` pattern.

### DatabaseSeeder is dev-only scaffolding

`database/seeders/DatabaseSeeder.php` just creates one test user (mostly
commented out) and isn't part of any tested flow — `make:seeder` has no
established multi-model project convention to follow if extended.
