---
name: http-request-and-validation-conventions
description: Why Livewire pages replace controllers/requests/policies/API resources in this app, and how middleware is registered. Use when running php artisan make:controller, make:middleware, make:request, make:policy, make:rule, make:resource, or make:exception, or when adding route-level authorization.
---

### Controllers, form requests, and policies aren't used

This is a Livewire-only app (no JSON API). `app/Http/Controllers` holds only
the untouched base `Controller.php` — a new page or action is a Livewire page
under `resources/views/pages` (see [[livewire-pages]]), not a
`make:controller` class. Likewise:

- `make:request` (Form Request classes) is unused — validation rules live in
  `*ValidationRules` Concerns traits shared between Livewire `$this->validate()`
  calls and `Validator::make()` in Action classes (see [[shared-concerns]]).
  Add a new rule set there, not as a Form Request.
- `make:policy` is unused — there's no Policy class anywhere. Admin-only
  access is gated by `EnsureIsAdmin` middleware (see
  [[admin-and-ops-commands]]); family-scoping/ownership checks are enforced
  inside `Manage*` Action methods, not via `Gate`/`can()`/Policy classes.
- `make:resource` (API Resources) is unused — there's no JSON API surface;
  Livewire renders Blade views directly.
- `make:rule` (custom `ValidationRule` classes) is unused — validation stays
  as plain rule arrays inside the `*ValidationRules` traits.

### Middleware: create normally, register by FQCN in the route group

`make:middleware` output goes in `app/Http/Middleware` as usual (see
`CheckPendingForcedLogout`, `EnsureIsAdmin`). Registration does **not** go
through `bootstrap/app.php`'s `withMiddleware()` (left empty) as a named
alias — it's referenced directly by class in the `Route::middleware([...])`
group in `routes/web.php`, e.g.
`Route::middleware(['auth', 'verified', CheckPendingForcedLogout::class])`.
Follow that pattern for new middleware rather than registering a global alias.

### Custom exceptions

`make:exception` has no established project convention — no custom
`Exception` subclasses exist yet. The one piece of exception-handling
customization is `bootstrap/app.php`'s `withExceptions()`, which forces JSON
rendering for `api/*` requests; there is no `api/*` routes file currently, so
this is inert scaffolding from the starter kit, not an active pattern to
extend.
