---
name: database-migrations
description: Naming and structure conventions for migrations in this repo (family scoping, soft deletes, enum columns, money columns). Use when running php artisan make:migration or editing files under database/migrations.
---

### Naming

Migrations follow `<timestamp>_create_<table>_table.php` for new tables and
`<timestamp>_add_<column>_column_to_<table>_table.php` /
`<timestamp>_add_<thing>_to_<table>_table.php` for alterations (see
`database/migrations/2026_06_10_020338_add_type_to_accounts_table.php`,
`..._add_due_date_to_accounts_table.php`). Generate with
`php artisan make:migration create_<table>_table` or
`php artisan make:migration add_<column>_column_to_<table>_table --table=<table>`
rather than hand-naming files.

### Structure

- Every table gets `$table->id()`, `$table->timestamps()`, and (for anything
  soft-deletable, which so far is everything user-facing) `$table->softDeletes()`.
- Family-scoped tables (`accounts`, `scheduled_transactions`, ...) declare the
  tenancy boundary with `$table->foreignIdFor(Family::class)`; tables scoped
  one level down (`transactions` under `accounts`) use
  `$table->foreignIdFor(Account::class)` instead — don't duplicate the family
  FK on child tables, derive family scope through the parent relation.
- Enum-backed columns are created as native SQL `enum` columns driven by the
  PHP enum's cases: `$table->enum('type', TransactionTypes::cases())`, not a
  plain `string` column. See [[model-and-enum-conventions]] — after adding or
  changing enum cases, `php artisan app:update-database-enums` must be run
  against a backed-up DB to keep these columns in sync; a migration alone
  does not do this for existing enum columns.
- Money/amount columns use `$table->double(...)->default(0)` (see `amount` on
  `transactions`, `expected_amount` on `scheduled_transactions`) — not
  `decimal`.
- `down()` always just `Schema::dropIfExists('<table>')` (or a matching
  `dropColumn`/`dropColumns` for additive migrations) — no data-preserving
  rollback logic.
