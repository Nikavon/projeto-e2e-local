---
name: model-and-enum-conventions
description: How Eloquent models declare fillable/hidden fields and how enum-backed columns are kept in sync with the database. Use when adding or editing a Model, adding/changing a PHP enum whose values are stored in a SQL enum column, or running php artisan make:cast or make:scope.
---

### Models

Models use PHP attributes instead of class properties for mass-assignment/serialization config: `#[Fillable(['...'])]` and `#[Hidden(['...'])]` (see `app/Models/User.php`, `Transaction.php`, `Account.php`, `Family.php`) rather than `protected $fillable`/`$hidden`. Enum-backed columns (`AccountTypes`, `Banks`, `TransactionTypes`, `TransactionStatuses`, `ScheduledTransactionPaymentStatuses`) are cast via `casts()` to native PHP enums, and the DB columns themselves are SQL `enum` types kept in sync manually — see `app/Console/Commands/UpdateDatabaseEnums.php`, which must be run (after confirming a backup) whenever an enum's cases change, to alter the DB `enum` columns to match. `User` dispatches `UserSaved`/`UserDeleted` events (handled by `app/Listeners/ModelEventSubscriber.php`) instead of using model observers.

### New enum

Add the PHP `enum` in `app/Enums`, then run `php artisan app:update-database-enums` against a backed-up DB to alter the corresponding SQL `enum` column(s).

### Not used: custom casts and query scopes

No model uses `make:cast` (custom `CastsAttributes` classes) — every typed
column is either a native PHP enum cast via `casts()` or a plain native type;
prefer that over writing a custom cast. No model defines a `make:scope`
(`#[Scope]`/`scopeX()`) query scope either — filtering is done in the
`Manage*`/`Gets*` Action methods that query models, not on the models
themselves. If a task genuinely needs one, there's no existing example to
match — follow Laravel's default output.
