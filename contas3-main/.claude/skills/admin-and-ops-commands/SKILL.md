---
name: admin-and-ops-commands
description: How admin-only pages are gated and how interactive setup/ops tasks are run as Artisan commands rather than admin UI. Use when working on an admin-only page/route under pages::administration.*, or on app:register-family/app:register-user/app:clear-user-session/app:update-database-enums.
---

### Admin & operational commands

Admin-only Livewire pages live under `pages::administration.*` and are gated by `EnsureIsAdmin` middleware (checks `auth()->user()->is_admin`, 404s otherwise — not a 403, to avoid revealing the route). `CheckPendingForcedLogout` middleware runs on every authenticated request and force-logs-out a user if an admin has flagged their session via `ForcedLogout`.

Interactive setup/ops tasks are Artisan commands using `Laravel\Prompts\form()` rather than admin UI: `app:register-family`, `app:register-user`, `app:clear-user-session`, `app:update-database-enums`.
