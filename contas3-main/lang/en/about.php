<?php

return [
    'nav_label' => 'About',
    'title' => 'About :app',
    'subtitle' => ':app is a family finance app for tracking bank accounts, credit cards and recurring bills across one or more households.',
    'on_this_page' => 'On this page',

    'for_users' => [
        'heading' => 'For users',

        'families' => [
            'heading' => 'Families',
            'paragraphs' => [
                'Every account and transaction belongs to a family. You can belong to more than one family and switch between them from the menu at the top of the sidebar; whichever family is selected is the one you see and act on everywhere else in the app. Use an invite code to add other people to your family.',
            ],
        ],

        'accounts' => [
            'heading' => 'Accounts',
            'paragraphs' => [
                'An account represents a bank account or a credit card at one of the supported banks (Banco do Brasil, Caixa or Nubank). Currency accounts (checking accounts) just track money in and out. Credit cards additionally have a closing date and a due date, which the app uses to work out which monthly statement a purchase belongs to.',
            ],
        ],

        'transactions' => [
            'heading' => 'Transactions',
            'paragraphs' => [
                'A transaction is a single movement of money on an account: a Pix, a bank transfer, a credit or debit card payment. Received transfers and Pix count as income; everything else counts as an expense. You can add transactions by hand, import them from a bank statement file, split one transaction into two, or edit and delete existing ones.',
                'The transactions list shows a Tag column with a "Scheduler" and/or "Planning" badge whenever a transaction is synced to one, so you can see the link without opening its Actions menu. The tag appears even when the sync is set not to count toward the balance.',
                'The Account Type column shows "Debit" or "Credit" depending on whether the transaction is on a currency account or a credit card - which matters because the two are grouped by different dates: a debit transaction is grouped into a month by its payment date, while a credit transaction is grouped by its debit date (the statement it falls on).',
                'The transactions list has an Options menu with switch filters for Account Type, Tags and Status - every switch starts on, so turning one off hides transactions matching it. The Tags filter has a "Scheduler", "Planning" and "Unknown" switch - "Unknown" stands for a transaction with no Scheduler or Planning tag at all, so turning it off is how you hide untagged transactions.',
            ],
        ],

        'schedulers' => [
            'heading' => 'Schedulers',
            'paragraphs' => [
                'Schedulers represent recurring bills or income, like rent, salary or subscriptions, that repeat every month. The amount shown for each scheduler is its final expected value: the original expected value, adjusted by the transactions linked to it (a linked transaction running the opposite direction raises what the scheduler has to cover). Expand a scheduler to see the original expected value, the final expected value and the current balance, which is what is still left to pay or receive. Each one shows a status on the home page: Paid, Pending or Overdue. You can link ("sync") a real transaction to a scheduler when it gets paid - a transaction can be synced to more than one scheduler, and each sync can optionally be excluded from the scheduler\'s balance, useful for recording a related transaction without it counting as payment. Syncing a transaction that runs the opposite direction from the scheduler (e.g. an outcome synced to an income scheduler) doesn\'t count as payment either - it raises what the scheduler is worth instead, since that money is otherwise unaccounted for. You can edit a scheduler for a single month only, from now on, or for its entire history; deleting a scheduler removes it from this month onwards, or across its entire history.',
                'Schedulers count towards your monthly balance by default, unlike plannings. You can switch this off with "Include schedulers in totals" from the home page\'s Options menu, which excludes every scheduler from the totals at once for your current session.',
            ],
        ],

        'plannings' => [
            'heading' => 'Plannings',
            'paragraphs' => [
                'Plannings represent recurring budgets, like a monthly grocery cap, that repeat every month just like schedulers. Expand a planning to see its description, its original expected value, its final expected value, its current balance and its short signature. The key difference: plannings are excluded from your monthly balance by default, and only count once you switch on "Include plannings in totals" from the home page\'s Options menu. That choice applies to every planning at once and is remembered for your session until you switch it off again - it isn\'t saved per planning or per month. Choose Income or Outcome for the planning\'s type to set its direction; unlike a scheduler, you can still sync several real transactions of either direction to the same planning over the month, and each sync can optionally be excluded from the planning\'s balance. Edit a planning for a single month only, from now on, or for its entire history; deleting a planning removes it from this month onwards, or across its entire history.',
            ],
        ],

        'home' => [
            'heading' => 'Home dashboard',
            'paragraphs' => [
                'The home page rolls the selected month into one dashboard: four summary cards (balance, income, outcome and the share of income you saved, each compared against the previous month), income and outcome broken down by week, a running balance chart across the month, your outcome by account, the month\'s schedulers with their payment status, the month\'s plannings with their spend against budget, and the biggest incomes and outcomes so far this month. The Options menu has two toggles - one to include or exclude all schedulers from your totals (on by default), and one to include or exclude all plannings from your totals (off by default); use the arrows to navigate between months.',
                'Under the weekly bars, three tiles show Scheduled (money committed through your schedulers), Planned (money committed through your plannings), and Unknown (real transactions not covered by either). A transaction synced to a Scheduler always counts as Scheduled, never Unknown - for example an expense you synced to an income Scheduler still shows as outcome, while raising what that Scheduler expects. The three always add up to that month\'s income or outcome - if you switch a source off in Options, its tile drops to R$ 0,00 and that money moves into Unknown instead, since the underlying transactions still count either way.',
                'Outcome by account and the biggest incomes/outcomes tables always show every recorded transaction of the month, ignoring both toggles entirely - a scheduler or a planning belongs to your family, not to any one account, so there is no correct account to attribute it to.',
            ],
        ],

        'year' => [
            'heading' => 'Year overview',
            'paragraphs' => [
                'The Year page rolls twelve months of your family\'s accounts into one report: net, income and outcome for the year (each compared against the same year-to-date period last year), income and outcome per month with a quarterly summary, a running balance chart across the year, your outcome by account, every scheduler\'s twelve-month payment status, every planning\'s year-to-date spend against its budget, and the biggest incomes and outcomes of the year. Use the arrows to move between years, or "Go to current year" from the Options menu to jump back.',
                'The Options menu has the same "Include schedulers in totals" and "Include plannings in totals" toggles as the home page, plus "Include projected months". With projected months on, all twelve months count towards the totals, even ones that haven\'t happened yet (their figures come entirely from your schedulers and plannings, since there are no real transactions for them yet). With it off, totals only cover January through the current month, and the year you\'re comparing against last year is truncated to the same number of months, so the comparison stays fair. A past year always shows as fully actual and a future year always shows as fully projected, regardless of this toggle - it only has an effect on the current year.',
                'A year always opens at R$ 0,00 on January 1st: monthly balances don\'t carry over from one month to the next in this app, so there is no balance inherited from the previous year either.',
            ],
        ],

        'year_by_account' => [
            'heading' => 'Outcome by account and month',
            'paragraphs' => [
                'This table always shows every recorded outcome transaction of the year, broken down by account and month - it ignores the "Include schedulers in totals" and "Include plannings in totals" toggles entirely, since a scheduler or a planning belongs to your family, not to any one account. Because of that, its "Recorded outcome" total can differ from the Outcome figure at the top of the page: a bill covered by an included scheduler is counted once, through the scheduler, in the totals above, while this table still shows it under the account it was actually paid from. When the two totals differ, a line under the table shows both figures side by side.',
            ],
        ],

        'settings' => [
            'heading' => 'Settings',
            'paragraphs' => [
                'From your profile menu you can update your profile information, switch between light, dark and system appearance, and manage security options such as two-factor authentication and passkeys.',
            ],
        ],
    ],

    'for_developers' => [
        'heading' => 'For developers',
        'badge' => 'Administrators only',

        'user_registration' => [
            'heading' => 'User registration',
            'paragraphs' => [
                'Self-service sign-up is disabled: FortifyServiceProvider comments out Fortify::registerView, so the register route is never wired up. New users are created from the command line with php artisan app:register-user, which uses Laravel Prompts to collect a name, email and password, creates the user through the CreatesNewUsers contract, then creates a new personal family for the user (named after their first name) and attaches them to it.',
                'A family can also be created on its own with php artisan app:register-family, without a user attached to it. To add a user to an existing family instead of their own new one, register them first and then have them join with that family\'s invite code from the Families page, the same way any user adds another member.',
                'Administrators can also create users from the app itself, without the command line, from the Users page under Administration. That form does exactly what app:register-user does under the hood (create the user through the CreatesNewUsers contract, then create and attach a new personal family), but it also lets the admin toggle Is Admin right away so the new user does not need a second step to gain administrator access.',
            ],
        ],

        'database_structure' => [
            'heading' => 'Database structure',
            'paragraphs' => [
                'Family has many Account, ScheduledTransaction and PlannedTransaction records, and belongs to many User records through the family_user pivot table (a user can belong to more than one family). Account has many Transaction records. ScheduledTransaction and PlannedTransaction each belong to many Transaction records (and vice versa) through the transaction_sync_with_schedulers and transaction_sync_with_plannings pivot tables respectively - so a single transaction can be linked ("synced") to more than one scheduler or planning. Each pivot row also carries a sum_to_balance boolean recording whether that particular link counts towards the scheduler\'s or planning\'s balance.',
            ],
        ],

        'database_enums' => [
            'heading' => 'Keeping enum columns in sync',
            'paragraphs' => [
                'Six columns are backed by native SQL enum types rather than plain strings, and cast to PHP enums on the model: transactions.type, transactions.status, accounts.bank, accounts.type, scheduled_transactions.type and planned_transactions.type. The last of these is cast to FlowTypes (income/outcome) rather than the full TransactionTypes enum, since a planning represents a budget direction rather than a specific payment channel. Adding, removing or renaming a case on the corresponding PHP enum in app/Enums does not change the database column by itself — the SQL enum keeps its old list of allowed values until the column is altered.',
                'Whenever one of those enums changes, run php artisan app:update-database-enums against a backed-up database. It asks for confirmation before doing anything, then alters each of the six columns in turn so the values it accepts match the current PHP enum cases.',
            ],
        ],

        'transaction_amount_sign' => [
            'heading' => 'Transaction amount sign',
            'paragraphs' => [
                'A transaction\'s amount is never entered signed. It is derived from its type: bank_transfer_received and pix_received are treated as positive (income); bank_transfer_sent, pix_sent, credit_card_payment and debit_card_payment are treated as negative (expense). The same type list also determines the default status assigned to a transaction: RECEIVED for positive types, PAID otherwise.',
            ],
        ],

        'credit_card_debit_date' => [
            'heading' => 'Credit card debit date',
            'paragraphs' => [
                'For credit card accounts, each transaction gets a debit_date that determines which monthly statement it belongs to, computed from the account\'s closing_date and due_date. The closing and due dates for the transaction\'s month are built first (if the closing date would fall on or after the due date, the closing date is pushed back a month so it always precedes it); both are then rolled forward one month at a time until the closing date falls after the payment date. The resulting due date becomes the transaction\'s debit_date, and credit card statements are grouped by that field rather than by payment_date.',
            ],
        ],

        'scheduled_transactions' => [
            'heading' => 'Scheduled transactions',
            'paragraphs' => [
                'A ScheduledTransaction row does not represent a single month; it covers a date range (start_date to end_date, an open end meaning "ongoing") and repeats its expected_amount and expected_date every month in that range. A random signature groups every row that belongs to the same recurring series across edits. When a scheduler is edited or deleted for a single month only, it is split ("isolated") into up to three rows sharing the same signature: an unchanged row for the months before the target month, an isolated row scoped to the target month, and an unchanged row for the months after it.',
                'The home and Year pages display the scheduler\'s final value (GetsScheduledTransactionValues::getScheduledTransactionFinalValue()) rather than expected_amount, which is labelled "Original expected value" in the details panel next to the "Current balance" (getScheduledTransactionBalance()); the home due/overdue totals sum that balance. Its payment status (Paid, Pending or Overdue) is derived, not stored: balance = expected_amount minus the sum of the amounts of every linked transaction whose pivot sum_to_balance is true. It counts as Paid once that balance reaches zero, or once its sign flips against the scheduler\'s own direction (i.e. it has been paid past what was owed). Otherwise it is Overdue once the expected date for the target month has passed, or Pending if it has not.',
                'A transaction can be linked to a scheduler with sum_to_balance left unchecked, which records the relationship (visible on both sides) without moving the scheduler\'s balance or payment status. When the transaction runs in the same direction as the scheduler it is left out of the month\'s raw totals while the scheduler is included, since the scheduler\'s value already covers that money; when it runs against the scheduler\'s direction it keeps counting as real income/outcome. Either way it never shows up as Unknown.',
                'Schedulers contribute to GetsAmounts totals unless it is called with $include_scheduled_transactions = false, driven by the home page\'s WithScheduledTransactionsIncludedInTotal trait (app/Concerns/Live/WithScheduledTransactionsIncludedInTotal.php), which defaults to true - the opposite default from plannings. When false, a transaction already linked to a scheduler still counts normally as a plain transaction, the same exclusion-only-when-included rule that applies to plannings.',
            ],
        ],

        'monthly_balance_calculation' => [
            'heading' => 'Monthly balance calculation',
            'paragraphs' => [
                'The balance shown for a month is the sum of every real transaction not covered by an included scheduler (linked to it and running in the same direction) or by an included planned transaction (a sum_to_balance = true link, same direction), plus, for every included scheduler active that month, its final value: expected_amount adjusted by its sum_to_balance-linked transactions. A linked transaction running the same direction as the scheduler is a (partial) payment, so it never lowers the final value below expected_amount, and any overshoot counts in full (income never counts for less than what is expected; an expense never counts for less, in absolute terms, than what is expected). A linked transaction running the opposite direction instead raises what the scheduler still has to cover - by that transaction\'s full amount - and, being real money that moved, it also keeps counting on the raw side. A same-direction transaction linked to a scheduler that is included this month is always removed from the raw side, whatever its sum_to_balance, because the scheduler\'s value already covers it. A transaction whose linked scheduler isn\'t included this month, or whose only planning links have sum_to_balance = false, keeps counting on the raw side, since it isn\'t counted on the scheduler/planning side either. This lets unpaid bills and unreceived income still show up in the month\'s projected balance without a real Transaction existing yet. Income and expense totals reuse the same calculation filtered to positive and negative types respectively, and the daily running-balance chart applies it cumulatively across the days of the month.',
                'Schedulers only contribute when GetsAmounts is called with $include_scheduled_transactions = true (the default), driven by the home page\'s WithScheduledTransactionsIncludedInTotal trait\'s session-backed property. PlannedTransaction records are computed the same way as schedulers (same-direction linked transactions clamped against expected_amount - max for an Income, min for an Outcome - and opposite-direction ones raising it instead), but only when GetsAmounts is called with $include_planned_transactions = true (the default is false, the opposite of schedulers). There is no per-row flag on either model: the home page passes its WithScheduledTransactionsIncludedInTotal / WithPlannedTransactionsIncludedInTotal traits\' session-backed properties (app/Concerns/Live, mirroring WithCurrentFamily/WithCurrentTime) into those arguments. When a flag is false, that source contributes nothing, but any real transaction already linked to one of its rows still counts normally as a plain transaction - the exclusion only kicks in when the scheduler/planning is actually included, so real spending is never silently dropped from the total.',
                'A PlannedTransaction has no expected_date, unlike a scheduler: it represents a budget for the whole month rather than a bill due on a specific day. The month-end balance is unaffected by that, since a running total ends at the same value no matter which day absorbs it, but the daily running-balance chart still needs a day-by-day breakdown. A scheduler\'s full calculated amount is placed on its expected_date, same as always, while an included planning\'s calculated amount is divided evenly across every day of the month it is active in, so its contribution accrues gradually rather than landing as a lump sum.',
                'GetsAmounts::getTotalEntriesAmountByOrigin() / getTotalExitsAmountByOrigin() (app/Actions/GetAmount.php) expose the same entries/exits totals split into an array{scheduled, planned, unknown} - the three raw locals the plain totals already computed and summed internally. getTotalEntriesAmount() / getTotalExitsAmount() are now one-liners calling array_sum() over their *ByOrigin counterpart, so the split and the total can never drift apart. The buckets are disjoint by construction: removeTransactionsCoveredByTotals() (the same private helper used everywhere else in this file) is what keeps a transaction from counting in "unknown" once its amount is already represented by an included scheduler or planning. The home page\'s Scheduled/Planned/Unknown tiles, under the weekly bars, are driven directly by these methods.',
                'GetsAmounts::getEntriesAndExitsAmountByWeekOfMonthByFamily() buckets a month into calendar weeks (Monday-Sunday) clamped to the month\'s own bounds, so the first and last weeks of a month can be shorter than seven days. Entries and exits transactions are fetched and origin-filtered separately, each run through removeTransactionsCoveredByTotals() on its own side, exactly like every other GetsAmounts method. A scheduler\'s whole calculated amount lands on the week containing its expected_date, same as the daily chart; an included planning\'s amount is spread evenly per day and a week is credited its share of days, so summing every week\'s income (or outcome) back up always equals getTotalEntriesAmount() (or getTotalExitsAmount()) for that month.',
            ],
        ],

        'year_aggregation' => [
            'heading' => 'Year-level aggregation',
            'paragraphs' => [
                'GetsAmounts, GetsTransactions, GetsScheduledTransactions and GetsPlannedTransactions are all month-scoped, so the Year page is backed by a parallel set of year-scoped contracts rather than looping the month methods twelve times (which would run on the order of a thousand queries per render once schedulers, plannings and the prior year\'s comparison are counted). GetsYearAmounts::getYearFiguresByFamily() (App\Actions\GetYearAmount) fetches the whole year in a small, constant number of queries via GetsTransactions::getTransactionsByYearByFamily(), GetsScheduledTransactions::getScheduledTransactionsByYearByFamily() and GetsPlannedTransactions::getPlannedTransactionsByYearByFamily(), then computes each of the twelve months in memory with the exact same math GetAmount uses for a single month - both actions share it through the app/Concerns/AmountsUtils trait, so the two pages can never disagree about what a given month\'s balance is. A test in GetsYearAmountsTest asserts this reconciliation directly, month by month, across every combination of the include-schedulers/include-plannings flags.',
                'The year-scoped transaction fetch preserves the existing account-type split (currency accounts by payment_date, credit cards by debit_date) but replaces the per-account loop with two whereIn queries, one per account type - flat in the number of accounts instead of linear in it. The scheduler/planning year fetches run one coarse query for every row that overlaps the year at all, then re-apply the exact per-month coverage predicate (start_date <= start of month and end_date null or >= end of month) in PHP for each of the twelve months; a row that only partially covers a month is correctly excluded from it, the same as the month-scoped methods.',
                'GetsScheduledTransactionYearSummaries and GetsPlannedTransactionYearSummaries group every row of the year by signature, not by row id, since editing a single month splits a scheduler or planning into up to three rows sharing one signature - the twelve-cell strip on the Year page is built from one of these summaries per logical scheduler. A month a signature has no covering row for is represented as null, a fourth state distinct from paid, pending and overdue. GetsScheduledTransactionValues::getScheduledTransactionActualValue() and GetsPlannedTransactionValues::getPlannedTransactionActualValue() were added alongside the existing *FinalValue() methods: the final value is floored/ceiled at the expected amount (what will hit the balance), while the actual value is the raw, unclamped sum of linked transactions (what has really happened so far) - the planning cards on the Year page use the actual value, since the final value would make every planning read as fully spent from the moment it\'s created.',
            ],
        ],

        'code_structure' => [
            'heading' => 'Code structure',
            'paragraphs' => [
                'Business logic lives in single Manage* action classes (app/Actions), each implementing one or more narrow Contracts interfaces bound in AppServiceProvider. Callers always resolve the interface, e.g. app(CreatesNewTransactions::class), rather than instantiating an action directly. Validation rules and pure data-prep helpers are shared between Livewire pages and actions through app/Concerns traits (*ValidationRules and *Utils) to avoid duplicating rules or calculations between the two.',
                'Pages are single-file Livewire ("Blaze") components: a ⚡-prefixed Blade file under resources/views/pages combining the PHP component class and its template, routed with Route::livewire(). The current family a user is operating on is tracked per-session by the WithCurrentFamily trait rather than by a route parameter.',
            ],
        ],
    ],
];
