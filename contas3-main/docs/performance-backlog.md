# Performance backlog

Findings from investigating slow loads on the transactions page (see the fix
in `resources/views/pages/transactions/⚡index.blade.php`, which hoisted the
per-row modals into shared page-level islands). These four are real but were
left out of that change because they touch `ManageTransaction`/`GetAmount`,
which the home and year pages also depend on — mixing them in would make any
regression hard to attribute to a single cause.

## 1. No indexes on any business table

**Status:** open

Every application table declares its foreign keys with `foreignIdFor(...)`
and no `->index()` / `->constrained()`, which in Laravel creates neither an
index nor a constraint. Verified against the local sqlite database — the only
indexes present belong to Laravel's own scaffolding (`cache`, `sessions`,
`jobs`, `users`) and the passkeys package. `transactions`, `accounts`,
`families`, `family_user`, `scheduled_transactions`, `planned_transactions`,
`transaction_sync_with_schedulers` and `transaction_sync_with_plannings` all
have zero indexes.

**Suggested fix:** one migration (see `.claude/skills/database-migrations`)
adding:
- `transactions(account_id, payment_date)`
- `transactions(account_id, debit_date)`
- `transactions(import_hash)` — used by `ManageTransaction::removeDuplicateTransactions`
- `transaction_sync_with_schedulers(transaction_id)` and `(scheduled_transaction_id)`
- `transaction_sync_with_plannings(transaction_id)` and `(planned_transaction_id)`
- `accounts(family_id)`
- `family_user(user_id, family_id)`
- `scheduled_transactions(family_id, start_date, end_date)` and `(signature)`
- `planned_transactions(family_id, start_date, end_date)` and `(signature)`

Must land together with finding 2 below to actually be used — see there for
why.

## 2. `whereMonth`/`whereYear` can't use an index

**Status:** open

`ManageTransaction::getTransactionsByMonthByFamily` and
`getTransactionsByYearByFamily` filter with `whereMonth('payment_date', ...)`
/ `whereYear('payment_date', ...)`, which on the sqlite driver compile to
`strftime('%m', "payment_date") = cast(? as text)` — a function applied to
the column. Confirmed with `EXPLAIN QUERY PLAN`: `SCAN transactions` even
against a hypothetical index on `payment_date`.

**Suggested fix:** replace with half-open range predicates
(`>= $start` and `< $start->copy()->addMonth()`), which an index on
`(account_id, payment_date)` (finding 1) can serve. Re-check every caller of
these two methods after changing them:
`resources/views/pages/transactions/⚡index.blade.php`,
`resources/views/pages/⚡year.blade.php`, `app/Actions/GetAmount.php`,
`app/Actions/GetYearAmount.php`.

## 3. `GetAmount` re-runs the same month query several times per render

**Status:** open

The triple `getTransactionsByMonthByFamily` /
`getScheduledTransactionsByMonthByFamily` /
`getPlannedTransactionsByMonthByFamily` is repeated verbatim across four of
`GetAmount`'s public methods, and
`getEntriesTransactionsByMonthByFamily` / `getExitsTransactionsByMonthByFamily`
each call `getTransactionsByMonthByFamily` again internally. A home page
rendering balance + income + expense + the daily chart therefore re-executes
the same (currently unindexed) month query many times over.

`app/Actions/GetYearAmount.php` already avoids this — it fetches once via
`getTransactionsByYearByFamily` and partitions the result in memory — and is
the pattern to copy here.

**Suggested fix:** per-request memoization in `GetAmount`, keyed by
family id + month + year, for the three underlying fetches. Affects the home
page (`resources/views/pages/⚡home.blade.php` and whatever it composes via
`GetAmount`), not the transactions page.

## 4. Suspected bug — `CONCAT()` is MySQL syntax, the driver is sqlite

**Status:** open, **unverified** — flagged from reading the code, not from
running it. Confirm actual behavior (throws vs. silently returns nothing)
before fixing.

`resources/views/components/transactions/⚡sync.blade.php:47` and the same
code in `⚡sync-transactions-to-planning.blade.php:51`,
`⚡vinculate-planning-value-list.blade.php:47` and
`⚡vinculate-scheduler-value-list.blade.php:47` build a search predicate with:

```php
$query->whereLike(DB::raw("CONCAT(transactions.description, ' - ', transactions.amount, ' - ', transactions.payment_date)"), '%'.trim($this->transaction_searchers[$index]).'%');
```

sqlite has no `CONCAT` function (it uses `||`), and both `.env` and
`.env.example` set `DB_CONNECTION=sqlite`.

**Suggested fix:** use `DB::raw("(transactions.description || ' - ' || transactions.amount || ' - ' || transactions.payment_date)")` for sqlite, or build the
predicate with `orWhereLike` across the individual columns to stay
driver-agnostic. Separately, note a leading-wildcard `LIKE` over a computed
expression can't use an index regardless of driver — worth reconsidering the
search approach if this field sees real traffic.
