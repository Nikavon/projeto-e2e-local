---
name: balance-calculation
description: How monthly balance, income, expense, and the daily running-balance chart are calculated across transactions, schedulers, and plannings. Use when touching app/Actions/GetAmount.php or any balance/income/expense figure shown on the home page or elsewhere.
---

### Entry points

`app/Actions/GetAmount.php` is the sole implementation of the `GetsAmounts` contract and the only place this math happens. All four methods are family+month+year scoped and all accept `bool $include_scheduled_transactions = true` and `bool $include_planned_transactions = false`:

- `getAmountOnMonthByFamily` — net balance for the month.
- `getTotalEntriesAmount` / `getTotalExitsAmount` — income-only / expense-only totals.
- `getAmountByDayOfMonthByFamily` — cumulative running balance per day, used for the home page chart.

### The core computation

For each of the three sources — real `Transaction`s, `ScheduledTransaction`s (unless `$include_scheduled_transactions` is false), `PlannedTransaction`s (only if `$include_planned_transactions` is true) — an amount is derived and summed. Entries/exits variants pre-filter scheduled/planned transactions to positive-only or negative-only types (via `positiveTransactionTypes()`/`negativeTransactionTypes()` — see the `shared-concerns` skill) before summing; the raw transaction side is already split at the query level (`getEntriesTransactionsByMonthByFamily` / `getExitsTransactionsByMonthByFamily`).

### Transaction↔scheduler/planning links are many-to-many, gated by `sum_to_balance`

A `Transaction` links to `ScheduledTransaction`/`PlannedTransaction` through two pivot tables (`transaction_sync_with_schedulers`, `transaction_sync_with_plannings` — models `TransactionSyncWithScheduler`/`TransactionSyncWithPlanning`), not a one-to-many FK: a transaction can be synced to more than one scheduler or planning. Each pivot row carries a `sum_to_balance` boolean, so a link can exist without counting towards the scheduler's/planning's balance (see `Transaction::scheduled_transactions()`/`planned_transactions()` and the reverse `ScheduledTransaction::transactions()`/`PlannedTransaction::transactions()`, both `belongsToMany` with `withPivot('sum_to_balance')`).

### Avoiding double-counting (`removeTransactionsCoveredByTotals`)

A real `Transaction` is dropped from the raw sum when:
- it has a `sum_to_balance = true` link to a `ScheduledTransaction` that **is** included this month (i.e. `$include_scheduled_transactions` is true), or
- it has a `sum_to_balance = true` link to a `PlannedTransaction` that **is** included this month.

In both cases the exclusion exists because that row's own calculated amount stands in for the linked transaction. A transaction whose only scheduler/planning links have `sum_to_balance = false` keeps counting as a plain transaction — the money would otherwise vanish entirely, since it isn't summed on the scheduler/planning side either. Likewise a transaction linked to a scheduler or planning that is **not** included this month keeps counting normally — the exclusion only kicks in once that source itself is included, so real spending is never silently dropped just because schedulers or plannings are toggled off. `removeTransactionsCoveredByTotals` batch-loads both relations via an `EloquentCollection::make($transactions)->loadMissing(...)` wrapper, since `GetsTransactions` returns a plain `Support\Collection`.

### Clamping against `expected_amount`

`calculateAmountOfScheduledTransaction` and `calculateAmountOfPlannedTransaction` both: sum the amounts of the `sum_to_balance = true`-linked real transactions, then clamp against the row's `expected_amount`:

- positive/income type → `max(sum_of_transactions, expected_amount)`
- negative/outcome type → `min(sum_of_transactions, expected_amount)`

This is why an unpaid bill or unreceived income still projects into the total at its expected value (nothing paid yet ⇒ the clamp returns `expected_amount`), while paying more or less than expected still reflects the real amount once it happens. `PlannedTransaction` uses `FlowTypes::INCOME`/`OUTCOME` instead of the full `TransactionTypes` enum for this check, since several linked transactions of either direction can be synced to the same planning.

### Day-of-month spreading (`getAmountByDayOfMonthByFamily`)

- An included scheduler's full calculated amount lands on its single `expected_date` — it has a real due date.
- An included planning's calculated amount is divided evenly across every day of the month (`daily_amount = total / days_in_month`) — a planning has no due date, so its contribution accrues gradually. Summing the daily amounts back up reproduces the same total as `getAmountOnMonthByFamily` by month-end.
- Real transactions use `debit_date` (falling back to `payment_date`).
- Days with no activity are zero-filled, then a running cumulative sum across all days produces the chart series.

### Where `$include_scheduled_transactions` / `$include_planned_transactions` come from

Callers don't hardcode these flags — they're read from session-backed traits (mirror `WithCurrentFamily`/`WithCurrentTime`; see the `shared-concerns` skill), driven by two independent home page toggles: `WithScheduledTransactionsIncludedInTotal` ("Include schedulers in totals", defaults to `true`) and `WithPlannedTransactionsIncludedInTotal` ("Include plannings in totals", defaults to `false`). The two flags default oppositely on purpose — schedulers already counted towards totals before plannings existed, so schedulers stay opt-out while plannings stay opt-in.

### Not the same as a scheduler's own payment status

`ManageScheduledTransaction::getScheduledTransactionBalance` / `getPaymentStatus` compute a *single scheduler's* Paid/Pending/Overdue status — a simpler, unclamped `expected_amount - paid_amount`, where `paid_amount` also only sums `sum_to_balance = true` links. That's a different calculation for a different purpose (per-row status badge) than the clamped, multi-source monthly totals here; don't conflate the two or assume one can be derived from the other. `ManagePlannedTransaction::getPlannedTransactionBalance` is the same shape for plannings.

### The former "adjust value" features now link instead of mutating

`AdjustsScheduledTransactionValueWithTransactions`/`AdjustsPlannedTransactionValueWithTransactions` used to mutate `expected_amount` directly via a direction-multiplier and persisted no relationship. They now write a pivot row (`syncWithoutDetaching`) with the given `sum_to_balance`, identically to `VinculateTransactionsTo*` — the two contracts differ only in that `Adjusts*` isolates the month itself before linking. Leaving `sum_to_balance` checked makes an "adjust value" link behave the same as a "sync" link.
