<?php

namespace Tests\Feature\GetsAmountsTest;

use App\Contracts\GetsAmounts;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Enums\FlowTypes;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use App\Models\Account;
use App\Models\Family;
use App\Models\PlannedTransaction;
use App\Models\ScheduledTransaction;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function createFamily(): Family
{
    return Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
}

function createAccount(Family $family): Account
{
    return Account::create([
        'family_id' => $family->id,
        'bank' => Banks::cases()[0]->value,
        'name' => 'Test Account',
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);
}

function createTransaction(Account $account, TransactionTypes $type, float $amount, string $date): Transaction
{
    return Transaction::create([
        'account_id' => $account->id,
        'description' => 'Test Transaction',
        'type' => $type->value,
        'amount' => $amount,
        'status' => in_array($type, [TransactionTypes::BANK_TRANSFER_RECEIVED, TransactionTypes::PIX_RECEIVED])
            ? TransactionStatuses::RECEIVED->value
            : TransactionStatuses::PAID->value,
        'payment_date' => $date,
    ]);
}

function createScheduledTransaction(Family $family, TransactionTypes $type, float $expected_amount, string $start_date, string $expected_date): ScheduledTransaction
{
    return ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Test Scheduler',
        'start_date' => $start_date,
        'end_date' => null,
        'expected_date' => $expected_date,
        'expected_amount' => $expected_amount,
        'type' => $type->value,
    ]);
}

function createPlannedTransaction(Family $family, FlowTypes $type, float $expected_amount, string $start_date): PlannedTransaction
{
    return PlannedTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Test Planned Transaction',
        'start_date' => $start_date,
        'end_date' => null,
        'expected_amount' => $expected_amount,
        'type' => $type->value,
    ]);
}

test('it sums non scheduled transactions and scheduled transaction amounts for the month', function () {
    $family = createFamily();
    $account = createAccount($family);

    createTransaction($account, TransactionTypes::PIX_RECEIVED, 500.0, '2026-08-10');
    createTransaction($account, TransactionTypes::PIX_SENT, -200.0, '2026-08-15');
    createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-08-01', '2026-08-05');

    $result = app(GetsAmounts::class)->getAmountOnMonthByFamily($family, 8, 2026);

    // 500 - 200 (transactions) + -800 (scheduled, no linked transactions so it's clamped to expected_amount)
    expect($result)->toEqual(-500.0);
});

test('it excludes transactions already linked to a scheduled transaction', function () {
    $family = createFamily();
    $account = createAccount($family);

    $scheduled_transaction = createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-08-01', '2026-08-05');
    $transaction = createTransaction($account, TransactionTypes::PIX_RECEIVED, 500.0, '2026-08-10');
    $scheduled_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => true]);

    $result = app(GetsAmounts::class)->getAmountOnMonthByFamily($family, 8, 2026);

    // PIX_RECEIVED is the opposite direction of the expense scheduler's own type, so it
    // doesn't fulfil the bill - the scheduler doesn't cover it. It raises what the scheduler
    // still has to cover (-800 - 500 = -1300) and keeps counting as real income on the raw
    // side: -1300 + 500 = -800.
    expect($result)->toEqual(-800.0);
});

test('a transaction of the same direction as the scheduler is clamped to the expected amount', function () {
    $family = createFamily();
    $account = createAccount($family);

    $scheduled_transaction = createScheduledTransaction($family, TransactionTypes::PIX_RECEIVED, 100.0, '2026-08-01', '2026-08-05');
    $transaction = createTransaction($account, TransactionTypes::PIX_RECEIVED, 10.0, '2026-08-10');
    $scheduled_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => true]);

    $result = app(GetsAmounts::class)->getAmountOnMonthByFamily($family, 8, 2026);

    // A same-direction linked transaction (income received against an income scheduler) is a
    // partial payment, not extra income: the scheduler still contributes its full expected
    // 100, unaffected by the smaller 10 received so far.
    expect($result)->toEqual(100.0);
});

test('a transaction of the opposite direction of the scheduler raises its final value', function () {
    $family = createFamily();
    $account = createAccount($family);

    $scheduled_transaction = createScheduledTransaction($family, TransactionTypes::PIX_RECEIVED, 100.0, '2026-08-01', '2026-08-05');
    $transaction = createTransaction($account, TransactionTypes::PIX_SENT, -10.0, '2026-08-10');
    $scheduled_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => true]);

    $result = app(GetsAmounts::class)->getAmountOnMonthByFamily($family, 8, 2026);

    // An outcome synced against an income scheduler with "count towards balance" on raises
    // what the scheduler is worth (100 expected + 10 that went out against it = 110), while
    // the -10 stays real outcome: 110 - 10 = 100.
    expect($result)->toEqual(100.0);
    expect(app(GetsAmounts::class)->getTotalExitsAmountByOrigin($family, 8, 2026)['scheduled'])->toEqual(-10.0);
});

test('a transaction linked to an included scheduler with sum to balance false is covered by the scheduler', function () {
    $family = createFamily();
    $account = createAccount($family);

    $scheduled_transaction = createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-08-01', '2026-08-05');
    $transaction = createTransaction($account, TransactionTypes::PIX_RECEIVED, 500.0, '2026-08-10');
    $scheduled_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => false]);

    // The link doesn't move the scheduler's value, and the transaction runs against the
    // scheduler's direction so it isn't covered by it: -800 + 500 = -300.
    expect(app(GetsAmounts::class)->getAmountOnMonthByFamily($family, 8, 2026))->toEqual(-300.0);

    // With schedulers excluded, nothing covers the transaction, so it counts normally.
    expect(app(GetsAmounts::class)->getAmountOnMonthByFamily($family, 8, 2026, include_scheduled_transactions: false))->toEqual(500.0);
});

test('an opposite direction transaction with sum to balance false is not lost and not unknown', function () {
    $family = createFamily();
    $account = createAccount($family);

    $scheduled_transaction = createScheduledTransaction($family, TransactionTypes::PIX_RECEIVED, 100.0, '2026-08-01', '2026-08-05');
    $transaction = createTransaction($account, TransactionTypes::PIX_SENT, -300.0, '2026-08-10');
    $scheduled_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => false]);

    // The link doesn't raise the scheduler, so the spending must still be counted on the
    // raw side: 100 - 300 = -200.
    expect(app(GetsAmounts::class)->getAmountOnMonthByFamily($family, 8, 2026))->toEqual(-200.0);

    $exits = app(GetsAmounts::class)->getTotalExitsAmountByOrigin($family, 8, 2026);
    expect($exits['scheduled'])->toEqual(-300.0);
    expect($exits['unknown'])->toEqual(0.0);
});

test('a scheduler linked transaction with sum to balance false is not unknown by origin', function () {
    $family = createFamily();
    $account = createAccount($family);

    $scheduled_transaction = createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-08-01', '2026-08-05');
    $transaction = createTransaction($account, TransactionTypes::PIX_SENT, -300.0, '2026-08-10');
    $scheduled_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => false]);

    $result = app(GetsAmounts::class)->getTotalExitsAmountByOrigin($family, 8, 2026);

    expect($result['unknown'])->toEqual(0.0);
    expect($result['scheduled'])->toEqual(-800.0);
});

test('it only sums positive type transactions and schedulers for entries', function () {
    $family = createFamily();
    $account = createAccount($family);

    createTransaction($account, TransactionTypes::PIX_RECEIVED, 500.0, '2026-08-10');
    createTransaction($account, TransactionTypes::PIX_SENT, -200.0, '2026-08-15');
    createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-08-01', '2026-08-05');

    $result = app(GetsAmounts::class)->getTotalEntriesAmount($family, 8, 2026);

    expect($result)->toEqual(500.0);
});

test('it only sums negative type transactions and schedulers for exits', function () {
    $family = createFamily();
    $account = createAccount($family);

    createTransaction($account, TransactionTypes::PIX_RECEIVED, 500.0, '2026-08-10');
    createTransaction($account, TransactionTypes::PIX_SENT, -200.0, '2026-08-15');
    createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-08-01', '2026-08-05');

    $result = app(GetsAmounts::class)->getTotalExitsAmount($family, 8, 2026);

    expect($result)->toEqual(-1000.0);
});

test('it returns a cumulative amount for every day of the month', function () {
    $family = createFamily();
    $account = createAccount($family);

    createTransaction($account, TransactionTypes::PIX_RECEIVED, 500.0, '2026-08-10');
    createTransaction($account, TransactionTypes::PIX_SENT, -200.0, '2026-08-15');
    createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-08-01', '2026-08-05');

    $result = app(GetsAmounts::class)->getAmountByDayOfMonthByFamily($family, 8, 2026);

    $days_in_month = Carbon::create(2026, 8)->daysInMonth();
    expect($result)->toHaveCount($days_in_month);
    expect($result->first()['date'])->toEqual('2026-08-01');
    expect($result->last()['date'])->toEqual('2026-08-31');

    // The cumulative amount on the last day of the month must equal the total month amount.
    expect($result->last()['amount'])->toEqual(-500.0);
});

test('passing include scheduled transactions false excludes it from the month total', function () {
    $family = createFamily();
    $account = createAccount($family);

    createTransaction($account, TransactionTypes::PIX_RECEIVED, 500.0, '2026-08-10');
    createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-08-01', '2026-08-05');

    $result = app(GetsAmounts::class)->getAmountOnMonthByFamily($family, 8, 2026, include_scheduled_transactions: false);

    expect($result)->toEqual(500.0);
});

test('a transaction linked to a scheduled transaction still counts as a plain transaction when not included', function () {
    $family = createFamily();
    $account = createAccount($family);

    $scheduled_transaction = createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-08-01', '2026-08-05');
    $transaction = createTransaction($account, TransactionTypes::PIX_RECEIVED, 500.0, '2026-08-10');
    $scheduled_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => true]);

    $result = app(GetsAmounts::class)->getAmountOnMonthByFamily($family, 8, 2026, include_scheduled_transactions: false);

    // Schedulers aren't included, so the scheduler contributes nothing, but the real linked
    // transaction still counts normally since real money was actually received.
    expect($result)->toEqual(500.0);
});

test('it excludes scheduled transactions from entries and exits when not included', function () {
    $family = createFamily();
    $account = createAccount($family);

    createTransaction($account, TransactionTypes::PIX_RECEIVED, 500.0, '2026-08-10');
    createTransaction($account, TransactionTypes::PIX_SENT, -200.0, '2026-08-15');
    createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-08-01', '2026-08-05');

    expect(app(GetsAmounts::class)->getTotalEntriesAmount($family, 8, 2026, include_scheduled_transactions: false))->toEqual(500.0);
    expect(app(GetsAmounts::class)->getTotalExitsAmount($family, 8, 2026, include_scheduled_transactions: false))->toEqual(-200.0);
});

test('an excluded scheduled transaction does not affect the daily chart', function () {
    $family = createFamily();
    $account = createAccount($family);

    createTransaction($account, TransactionTypes::PIX_RECEIVED, 500.0, '2026-08-10');
    createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-08-01', '2026-08-05');

    $result = app(GetsAmounts::class)->getAmountByDayOfMonthByFamily($family, 8, 2026, include_scheduled_transactions: false);

    // The cumulative amount on the last day of the month must equal the total month amount,
    // with the scheduler's -800 excluded.
    expect($result->last()['amount'])->toEqual(500.0);
});

test('a planned transaction is not included by default', function () {
    $family = createFamily();

    createPlannedTransaction($family, FlowTypes::OUTCOME, -800.0, '2026-08-01');

    $result = app(GetsAmounts::class)->getAmountOnMonthByFamily($family, 8, 2026);

    expect($result)->toEqual(0.0);
});

test('passing include planned transactions true counts towards the month total', function () {
    $family = createFamily();

    createPlannedTransaction($family, FlowTypes::OUTCOME, -800.0, '2026-08-01');

    $result = app(GetsAmounts::class)->getAmountOnMonthByFamily($family, 8, 2026, include_planned_transactions: true);

    expect($result)->toEqual(-800.0);
});

test('a transaction linked to a planned transaction still counts as a plain transaction when not included', function () {
    $family = createFamily();
    $account = createAccount($family);

    $planned_transaction = createPlannedTransaction($family, FlowTypes::OUTCOME, -800.0, '2026-08-01');
    $transaction = createTransaction($account, TransactionTypes::DEBIT_CARD_PAYMENT, -300.0, '2026-08-10');
    $planned_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => true]);

    $result = app(GetsAmounts::class)->getAmountOnMonthByFamily($family, 8, 2026);

    // Plannings aren't included, so the planning contributes nothing, but the real linked
    // transaction still counts normally since real money was actually spent.
    expect($result)->toEqual(-300.0);
});

test('a transaction linked to a planned transaction is excluded from the raw sum when included', function () {
    $family = createFamily();
    $account = createAccount($family);

    $planned_transaction = createPlannedTransaction($family, FlowTypes::OUTCOME, -800.0, '2026-08-01');
    $transaction = createTransaction($account, TransactionTypes::DEBIT_CARD_PAYMENT, -300.0, '2026-08-10');
    $planned_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => true]);

    $result = app(GetsAmounts::class)->getAmountOnMonthByFamily($family, 8, 2026, include_planned_transactions: true);

    // The linked transaction is excluded from the raw sum. The planned transaction's own calculated
    // amount sums its linked transactions (-300), but since that's greater than the negative
    // expected_amount, it's clamped to expected_amount (-800).
    expect($result)->toEqual(-800.0);
});

test('a transaction linked to an included planned transaction with sum to balance false still counts as plain', function () {
    $family = createFamily();
    $account = createAccount($family);

    $planned_transaction = createPlannedTransaction($family, FlowTypes::OUTCOME, -800.0, '2026-08-01');
    $transaction = createTransaction($account, TransactionTypes::DEBIT_CARD_PAYMENT, -300.0, '2026-08-10');
    $planned_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => false]);

    $result = app(GetsAmounts::class)->getAmountOnMonthByFamily($family, 8, 2026, include_planned_transactions: true);

    // The planning is included, but the link is sum_to_balance = false, so the planning's
    // calculated amount stays clamped to expected_amount (-800), and the transaction keeps
    // counting normally on the raw side: -300 + -800 = -1100.
    expect($result)->toEqual(-1100.0);
});

test('an included planned transaction sums multiple linked transactions of different types', function () {
    $family = createFamily();
    $account = createAccount($family);

    $planned_transaction = createPlannedTransaction($family, FlowTypes::OUTCOME, -800.0, '2026-08-01');
    $expense = createTransaction($account, TransactionTypes::DEBIT_CARD_PAYMENT, -300.0, '2026-08-10');
    $planned_transaction->transactions()->attach($expense->id, ['sum_to_balance' => true]);
    $refund = createTransaction($account, TransactionTypes::PIX_RECEIVED, 50.0, '2026-08-12');
    $planned_transaction->transactions()->attach($refund->id, ['sum_to_balance' => true]);

    $result = app(GetsAmounts::class)->getAmountOnMonthByFamily($family, 8, 2026, include_planned_transactions: true);

    // The -300 expense is the same direction as the outcome planning, so it's covered by it
    // (a partial fulfillment, clamped against the expectation). The +50 refund runs the
    // opposite direction: it raises what the planning still has to cover (-800 - 50 = -850
    // expectation, and -300 doesn't exceed that, so the final value is -850) and keeps
    // counting as real income on the raw side: -850 + 50 = -800.
    expect($result)->toEqual(-800.0);
});

test('an included income planned transaction counts towards entries not exits', function () {
    $family = createFamily();

    createPlannedTransaction($family, FlowTypes::INCOME, 800.0, '2026-08-01');

    expect(app(GetsAmounts::class)->getTotalEntriesAmount($family, 8, 2026, include_planned_transactions: true))->toEqual(800.0);
    expect(app(GetsAmounts::class)->getTotalExitsAmount($family, 8, 2026, include_planned_transactions: true))->toEqual(0.0);
});

test('an included outcome planned transaction counts towards exits not entries', function () {
    $family = createFamily();

    createPlannedTransaction($family, FlowTypes::OUTCOME, -800.0, '2026-08-01');

    expect(app(GetsAmounts::class)->getTotalEntriesAmount($family, 8, 2026, include_planned_transactions: true))->toEqual(0.0);
    expect(app(GetsAmounts::class)->getTotalExitsAmount($family, 8, 2026, include_planned_transactions: true))->toEqual(-800.0);
});

test('an included planned transaction spreads its amount evenly across every day of the month', function () {
    $family = createFamily();

    // September 2026 has exactly 30 days, so a -30 planning adds -1/day.
    createPlannedTransaction($family, FlowTypes::OUTCOME, -30.0, '2026-09-01');

    $result = app(GetsAmounts::class)->getAmountByDayOfMonthByFamily($family, 9, 2026, include_planned_transactions: true);

    $by_date = $result->keyBy('date');
    expect($by_date->get('2026-09-01')['amount'])->toEqual(-1.0);
    expect($by_date->get('2026-09-15')['amount'])->toEqual(-15.0);
    expect($by_date->get('2026-09-30')['amount'])->toEqual(-30.0);
});

test('the entries and exits breakdown splits by origin', function () {
    $family = createFamily();
    $account = createAccount($family);

    createTransaction($account, TransactionTypes::PIX_RECEIVED, 500.0, '2026-08-10');
    createTransaction($account, TransactionTypes::PIX_SENT, -200.0, '2026-08-15');
    createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-08-01', '2026-08-05');
    createScheduledTransaction($family, TransactionTypes::BANK_TRANSFER_RECEIVED, 1000.0, '2026-08-01', '2026-08-05');
    createPlannedTransaction($family, FlowTypes::OUTCOME, -300.0, '2026-08-01');
    createPlannedTransaction($family, FlowTypes::INCOME, 150.0, '2026-08-01');

    $entries = app(GetsAmounts::class)->getTotalEntriesAmountByOrigin($family, 8, 2026, include_planned_transactions: true);
    $exits = app(GetsAmounts::class)->getTotalExitsAmountByOrigin($family, 8, 2026, include_planned_transactions: true);

    expect($entries)->toEqual(['scheduled' => 1000.0, 'planned' => 150.0, 'unknown' => 500.0]);
    expect($exits)->toEqual(['scheduled' => -800.0, 'planned' => -300.0, 'unknown' => -200.0]);
});

test('the entries and exits breakdown sums to the plain totals', function () {
    $family = createFamily();
    $account = createAccount($family);

    createTransaction($account, TransactionTypes::PIX_RECEIVED, 500.0, '2026-08-10');
    createTransaction($account, TransactionTypes::PIX_SENT, -200.0, '2026-08-15');
    createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-08-01', '2026-08-05');
    createPlannedTransaction($family, FlowTypes::INCOME, 150.0, '2026-08-01');

    $entries = app(GetsAmounts::class)->getTotalEntriesAmountByOrigin($family, 8, 2026, include_planned_transactions: true);
    $exits = app(GetsAmounts::class)->getTotalExitsAmountByOrigin($family, 8, 2026, include_planned_transactions: true);

    expect(array_sum($entries))->toEqual(app(GetsAmounts::class)->getTotalEntriesAmount($family, 8, 2026, include_planned_transactions: true));
    expect(array_sum($exits))->toEqual(app(GetsAmounts::class)->getTotalExitsAmount($family, 8, 2026, include_planned_transactions: true));
});

test('the breakdown moves a covered transaction into unknown when its scheduler is excluded', function () {
    $family = createFamily();
    $account = createAccount($family);

    $scheduled_transaction = createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-08-01', '2026-08-05');
    $transaction = createTransaction($account, TransactionTypes::DEBIT_CARD_PAYMENT, -800.0, '2026-08-10');
    $scheduled_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => true]);

    $included = app(GetsAmounts::class)->getTotalExitsAmountByOrigin($family, 8, 2026);
    $excluded = app(GetsAmounts::class)->getTotalExitsAmountByOrigin($family, 8, 2026, include_scheduled_transactions: false);

    // Included: the scheduler's calculated amount stands in for the linked transaction.
    expect($included)->toEqual(['scheduled' => -800.0, 'planned' => 0.0, 'unknown' => 0.0]);

    // Excluded: the scheduler contributes nothing, and its linked transaction falls back to
    // counting as a plain, unknown transaction instead of vanishing from the breakdown.
    expect($excluded)->toEqual(['scheduled' => 0.0, 'planned' => 0.0, 'unknown' => -800.0]);
});

test('the breakdown keeps a planning linked transaction as planned when its planning is excluded', function () {
    $family = createFamily();
    $account = createAccount($family);

    $planned_transaction = createPlannedTransaction($family, FlowTypes::OUTCOME, -300.0, '2026-08-01');
    $transaction = createTransaction($account, TransactionTypes::DEBIT_CARD_PAYMENT, -300.0, '2026-08-10');
    $planned_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => true]);

    // Plannings are excluded by default, so the planning contributes nothing, but the
    // transaction linked to it still counts as planned instead of unknown.
    $excluded = app(GetsAmounts::class)->getTotalExitsAmountByOrigin($family, 8, 2026);

    // Explicitly included: the planning's calculated amount stands in for the transaction.
    $included = app(GetsAmounts::class)->getTotalExitsAmountByOrigin($family, 8, 2026, include_planned_transactions: true);

    expect($excluded)->toEqual(['scheduled' => 0.0, 'planned' => -300.0, 'unknown' => 0.0]);
    expect($included)->toEqual(['scheduled' => 0.0, 'planned' => -300.0, 'unknown' => 0.0]);
});

test('weekly buckets are clamped to the month and cover every day', function () {
    $family = createFamily();

    $weeks = app(GetsAmounts::class)->getEntriesAndExitsAmountByWeekOfMonthByFamily($family, 9, 2026);

    expect($weeks->first()['start']->format('Y-m-d'))->toEqual('2026-09-01');
    expect($weeks->last()['end']->format('Y-m-d'))->toEqual('2026-09-30');

    // Every day of the month belongs to exactly one week, with no gap or overlap.
    $total_days = $weeks->sum(fn (array $week) => $week['start']->diffInDays($week['end']) + 1);
    expect($total_days)->toEqual(30);
});

test('weekly income and outcome sum to the month totals', function () {
    $family = createFamily();
    $account = createAccount($family);

    createTransaction($account, TransactionTypes::PIX_RECEIVED, 500.0, '2026-09-03');
    createTransaction($account, TransactionTypes::PIX_SENT, -200.0, '2026-09-17');
    createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-09-01', '2026-09-05');
    createPlannedTransaction($family, FlowTypes::OUTCOME, -300.0, '2026-09-01');

    $weeks = app(GetsAmounts::class)->getEntriesAndExitsAmountByWeekOfMonthByFamily($family, 9, 2026, include_planned_transactions: true);

    expect($weeks->sum('income'))->toEqual(app(GetsAmounts::class)->getTotalEntriesAmount($family, 9, 2026, include_planned_transactions: true));
    expect($weeks->sum('outcome'))->toEqual(app(GetsAmounts::class)->getTotalExitsAmount($family, 9, 2026, include_planned_transactions: true));
});

test('a scheduler lands entirely in the week of its expected date', function () {
    $family = createFamily();

    // Sep 25, 2026 falls in the last calendar week of the month (Sep 21-27, clamped to Sep 30).
    createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -400.0, '2026-09-01', '2026-09-25');

    $weeks = app(GetsAmounts::class)->getEntriesAndExitsAmountByWeekOfMonthByFamily($family, 9, 2026)->values();

    $week_outcomes = $weeks->pluck('outcome');
    expect($week_outcomes->sum())->toEqual(-400.0);

    $week_containing_25th = $weeks->first(fn (array $week) => $week['start']->day <= 25 && $week['end']->day >= 25);
    expect($week_containing_25th['outcome'])->toEqual(-400.0);
});

test('excluding scheduled transactions removes them from every week', function () {
    $family = createFamily();

    createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -400.0, '2026-09-01', '2026-09-25');

    $weeks = app(GetsAmounts::class)->getEntriesAndExitsAmountByWeekOfMonthByFamily($family, 9, 2026, include_scheduled_transactions: false);

    expect($weeks->sum('outcome'))->toEqual(0.0);
});

test('outcome by account only sums negative type transactions for the month', function () {
    $family = createFamily();
    $account = createAccount($family);

    createTransaction($account, TransactionTypes::PIX_SENT, -200.0, '2026-08-10');
    createTransaction($account, TransactionTypes::PIX_RECEIVED, 500.0, '2026-08-11');

    // Outside the month, must not count.
    createTransaction($account, TransactionTypes::PIX_SENT, -900.0, '2026-09-10');

    $result = app(GetsAmounts::class)->getExitsAmountByAccountByMonthByFamily($family, 8, 2026);

    expect($result)->toEqual([$account->id => -200.0]);
});

test('outcome by account seeds every account at zero even with no transactions', function () {
    $family = createFamily();
    $account = createAccount($family);

    $result = app(GetsAmounts::class)->getExitsAmountByAccountByMonthByFamily($family, 8, 2026);

    expect($result)->toEqual([$account->id => 0.0]);
});
