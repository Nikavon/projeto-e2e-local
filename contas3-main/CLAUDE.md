# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project overview

"Nossas Contas" is a family finance / bill-tracking app built on the Laravel Livewire Starter Kit (Laravel 13, Livewire 4, Flux/Flux Pro UI, Tailwind v4). Families share accounts (bank accounts or credit cards) and record transactions against them; scheduled/recurring transactions can be materialized into real transactions.

## Commands

Composer scripts (`composer run <script>`) are the canonical entry points:

- `composer setup` — install PHP + JS deps, create `.env`, generate app key, migrate, build assets. Use for first-time setup only.
- `composer dev` — runs the full dev stack concurrently: `php artisan serve`, `php artisan queue:listen`, `php artisan app:logs` (log tailing: Pail where `pcntl` exists, otherwise follows `storage/logs/laravel.log`, e.g. on Windows), and `npm run dev` (Vite). This is the normal way to run the app locally.
- `composer lint` — run Pint (Laravel preset) and auto-fix style, in parallel.
- `composer lint:check` — Pint in check-only mode (no changes), used in CI.
- `composer test` — clears config cache, runs `lint:check`, then `php artisan test`. This is what CI (`ci:check`) runs.
- `php artisan test` (or `vendor/bin/pest`) — run the test suite directly. Tests are written with Pest (on top of PHPUnit; config in `tests/Pest.php` + `phpunit.xml`) and run against an in-memory sqlite DB.
- `vendor/bin/pest tests/Browser` — run only the real-browser E2E tests (Pest browser plugin + Playwright; needs `npx playwright install chromium` once). Add `--headed` to watch the browser, `--debug` to pause on failure.
- `php artisan test --filter=TestName` or `php artisan test tests/Feature/Path/SomeTest.php` — run a single test/file.
- `npm run dev` / `npm run build` — Vite dev server / production asset build (Tailwind v4, Alpine plugins, Bunny-hosted fonts).

No standalone JS test runner or linter is configured; `resources/js` is minimal (Alpine + passkeys glue), so most logic changes are PHP-side.

Auth note: `composer.json` pulls `livewire/flux-pro` from a private Composer repo (`composer.fluxui.dev`); `auth.json` (gitignored, not present in a fresh clone) holds those credentials.

## Architecture

### Contracts → Actions binding

Business logic lives in single "manager" Action classes (`app/Actions/Manage*.php`, e.g. `ManageTransaction`, `ManageAccount`, `ManageFamily`, `ManageUser`, `ManageScheduledTransaction`, `ManageBackups`, `ManageDatabase`, `ManageSession`, `ManageAdmin`) which implement one or more narrow, single-verb `app/Contracts/*.php` interfaces (`CreatesNewTransactions`, `EditsTransactions`, `DeletesTransactions`, `GetsTransactions`, `RemovesDuplicatedTransactions`, etc.). Interfaces are bound to their implementations in `App\Providers\AppServiceProvider::$bindings`.

Callers (Livewire page components, console commands, other actions) never `new` a manager directly — they resolve the interface: `app(CreatesNewTransactions::class)->createTransaction($input)`. When adding a new capability, add/extend a Contract interface, implement it on the relevant `Manage*` action, and register the binding in `AppServiceProvider::$bindings`.

### Family-scoped multi-tenancy

`Family` is the tenancy boundary: a `Family` has many `Account`s and `ScheduledTransaction`s; an `Account` has many `Transaction`s; users belong to families via a `family_user` pivot (`User::families()` / `Family::users()`). The "current family" a user is operating on is tracked per-session (not a route parameter).

## Conventions

- New business operation: define/extend a `Contracts` interface, implement on the matching `Manage*` Action, bind it in `AppServiceProvider::$bindings`, call it via `app(Interface::class)` — don't instantiate Action classes directly.
- Where documentation is needed (e.g. explaining a method on a `Contracts` interface), always use a standard `/** ... */` PHPDoc block above the declaration — not an inline `//` comment. Omit `@param`/`@return` tags that just restate a native type hint already in the signature; Pint's `no_superfluous_phpdoc_tags` rule (run via `composer lint`) strips those. Only keep `@param`/`@return` when they add information a native type hint can't express, e.g. `@return Collection<ScheduledTransaction>`.

Topic-specific conventions (Livewire pages, shared Concerns traits, models/enums, admin & ops commands, transaction import, bulk test writing) live as Claude Code Skills and load automatically when relevant — no need to duplicate them here.

## Rules

@.claude/rules/dotclaude-hygiene.md
@.claude/rules/keep-about-page-updated.md
