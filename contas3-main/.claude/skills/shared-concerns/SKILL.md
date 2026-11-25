---
name: shared-concerns
description: How shared logic is factored into app/Concerns traits (validation rules, data-prep utils, Livewire-only behavior, computed dropdown properties), and the sign-helper convention for transaction/scheduler value math. Use when adding or editing a *ValidationRules/*Utils/Live trait, or when code needs to know if a transaction increases or decreases a balance.
---

### Shared logic via Concerns (traits)

`app/Concerns/*` traits factor out logic reused between Livewire page components and Action classes, split by role:

- `*ValidationRules` traits (`TransactionValidationRules`, `AccountValidationRules`, `FamilyValidationRules`, `ScheduledTransactionValidationRules`, `PasswordValidationRules`, `ProfileValidationRules`) return Laravel validation rule arrays and are used both in `$this->validate()` calls inside Livewire components and in `Validator::make()` calls inside Action classes — keep both call sites using the same trait method instead of duplicating rules.
- `*Utils` traits (`TransactionsUtils`, `AccountsUtils`, `ScheduledTransactionsUtils`) hold pure data-prep helpers (normalizing enum/string input, computing debit dates, status-from-type logic, etc.) shared the same way.
- `app/Concerns/Live/*` traits are Livewire-only behavior mixed into page components: `WithCurrentFamily`, `WithCurrentTime`, `WithCheckAccountsExistence`.
- `app/Concerns/Live/Properties/With*Property` traits each expose one `#[Computed]` property for a dropdown/list data source (accounts, banks, users, transaction types/statuses, import file types, families) so pages can `use` only the properties they need.

Reuse validation/data-prep logic via these existing concerns rather than duplicating rules between a Livewire component and its Action.

### Use TransactionsUtils sign helpers, never re-derive the sign

Any code that needs to know whether a transaction or scheduled transaction increases or decreases a balance must call `positiveTransactionTypes()` / `negativeTransactionTypes()` from `app/Concerns/TransactionsUtils.php` — never hardcode or re-derive polarity from `TransactionTypes` cases directly. This is the established pattern in `ManageTransaction`, `ManageScheduledTransaction`, `ManagePlannedTransaction`, and `GetAmount`; bypassing it previously produced an inverted-sign bug when linking a transaction to a scheduler.
