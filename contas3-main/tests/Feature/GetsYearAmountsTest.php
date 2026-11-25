<?php

namespace Tests\Feature\GetsYearAmountsTest;

use App\Contracts\GetsAmounts;
use App\Contracts\GetsYearAmounts;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function createFamily(): Family
{
    return Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
}

function createAccount(Family $family, AccountTypes $type = AccountTypes::CURRENCY_ACCOUNT): Account
{
    return Account::create([
        'family_id' => $family->id,
        'bank' => Banks::cases()[0]->value,
        'name' => 'Test Account',
        'type' => $type->value,
    ]);
}

function createTransaction(Account $account, TransactionTypes $type, float $amount, string $payment_date, ?string $debit_date = null): Transaction
{
    return Transaction::create([
        'account_id' => $account->id,
        'description' => 'Test Transaction',
        'type' => $type->value,
        'amount' => $amount,
        'status' => TransactionStatuses::PAID->value,
        'payment_date' => $payment_date,
        'debit_date' => $debit_date,
    ]);
}

function createScheduledTransaction(Family $family, TransactionTypes $type, float $expected_amount, string $start_date, ?string $end_date, string $expected_date): ScheduledTransaction
{
    return ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Test Scheduler',
        'start_date' => $start_date,
        'end_date' => $end_date,
        'expected_date' => $expected_date,
        'expected_amount' => $expected_amount,
        'type' => $type->value,
    ]);
}

function createPlannedTransaction(Family $family, FlowTypes $type, float $expected_amount, string $start_date, ?string $end_date = null): PlannedTransaction
{
    return PlannedTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Test Planned Transaction',
        'start_date' => $start_date,
        'end_date' => $end_date,
        'expected_amount' => $expected_amount,
        'type' => $type->value,
    ]);
}

test('it reconciles with the monthly amounts for every month', function () {
    $family = createFamily();
    $currency_account = createAccount($family, AccountTypes::CURRENCY_ACCOUNT);
    $credit_card = createAccount($family, AccountTypes::CREDIT_CARD);

    createTransaction($currency_account, TransactionTypes::PIX_RECEIVED, 500.0, '2026-01-10');
    createTransaction($currency_account, TransactionTypes::PIX_SENT, -150.0, '2026-03-05');
    createTransaction($credit_card, TransactionTypes::CREDIT_CARD_PAYMENT, -300.0, '2026-06-20', '2026-07-10');

    $scheduler = createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-01-01', '2026-08-31', '2026-01-05');
    $linked_transaction = createTransaction($currency_account, TransactionTypes::DEBIT_CARD_PAYMENT, -400.0, '2026-05-12');
    $scheduler->transactions()->attach($linked_transaction->id, ['sum_to_balance' => true]);

    $unlinked_scheduler_transaction = createTransaction($currency_account, TransactionTypes::DEBIT_CARD_PAYMENT, -50.0, '2026-05-20');
    $scheduler->transactions()->attach($unlinked_scheduler_transaction->id, ['sum_to_balance' => false]);

    $planning = createPlannedTransaction($family, FlowTypes::OUTCOME, -200.0, '2026-01-01', null);
    $planning_linked_transaction = createTransaction($currency_account, TransactionTypes::DEBIT_CARD_PAYMENT, -60.0, '2026-04-08');
    $planning->transactions()->attach($planning_linked_transaction->id, ['sum_to_balance' => true]);

    foreach ([[true, false], [false, true], [true, true], [false, false]] as [$include_scheduled, $include_planned]) {
        $year_figures = app(GetsYearAmounts::class)->getYearFiguresByFamily($family, 2026, $include_scheduled, $include_planned);

        foreach (range(1, 12) as $month) {
            $expected_net = app(GetsAmounts::class)->getAmountOnMonthByFamily($family, $month, 2026, $include_scheduled, $include_planned);
            $expected_income = app(GetsAmounts::class)->getTotalEntriesAmount($family, $month, 2026, $include_scheduled, $include_planned);
            $expected_outcome = app(GetsAmounts::class)->getTotalExitsAmount($family, $month, 2026, $include_scheduled, $include_planned);

            expect($year_figures['months'][$month]['net'])->toEqualWithDelta($expected_net, 0.001, "net mismatch on month {$month} (sched={$include_scheduled}, planned={$include_planned})");
            expect($year_figures['months'][$month]['income'])->toEqualWithDelta($expected_income, 0.001, "income mismatch on month {$month} (sched={$include_scheduled}, planned={$include_planned})");
            expect($year_figures['months'][$month]['outcome'])->toEqualWithDelta($expected_outcome, 0.001, "outcome mismatch on month {$month} (sched={$include_scheduled}, planned={$include_planned})");
        }
    }
});

test('credit card transactions are bucketed by debit date not payment date', function () {
    $family = createFamily();
    $credit_card = createAccount($family, AccountTypes::CREDIT_CARD);

    // Payment made in December but only debited the following January.
    createTransaction($credit_card, TransactionTypes::CREDIT_CARD_PAYMENT, -100.0, '2026-12-28', '2027-01-10');

    $year_2026 = app(GetsYearAmounts::class)->getYearFiguresByFamily($family, 2026);
    $year_2027 = app(GetsYearAmounts::class)->getYearFiguresByFamily($family, 2027);

    expect($year_2026['months'][12]['outcome'])->toEqual(0.0);
    expect($year_2027['months'][1]['outcome'])->toEqual(-100.0);
});

test('exits are returned signed negative', function () {
    $family = createFamily();
    $account = createAccount($family);

    createTransaction($account, TransactionTypes::PIX_SENT, -150.0, '2026-04-01');

    $year_figures = app(GetsYearAmounts::class)->getYearFiguresByFamily($family, 2026);

    expect($year_figures['months'][4]['outcome'])->toEqual(-150.0);
    expect($year_figures['months'][4]['net'])->toEqual(-150.0);
});

test('the running balance opens at zero and is the cumulative sum of the monthly nets', function () {
    $family = createFamily();
    $account = createAccount($family);

    createTransaction($account, TransactionTypes::PIX_RECEIVED, 100.0, '2026-01-05');
    createTransaction($account, TransactionTypes::PIX_SENT, -40.0, '2026-02-05');

    $year_figures = app(GetsYearAmounts::class)->getYearFiguresByFamily($family, 2026);

    expect($year_figures['cumulative'][1])->toEqual(100.0);
    expect($year_figures['cumulative'][2])->toEqual(60.0);

    // No further activity for the rest of the year: the cumulative balance stays flat.
    expect($year_figures['cumulative'][12])->toEqual(60.0);
});

test('a transaction linked to a scheduler is only removed from the month that scheduler covers', function () {
    $family = createFamily();
    $account = createAccount($family);

    // The scheduler only covers March...
    $scheduler = createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-03-01', '2026-03-31', '2026-03-05');

    // ...but the linked transaction actually happened in July, on the same account.
    $july_transaction = createTransaction($account, TransactionTypes::CREDIT_CARD_PAYMENT, -100.0, '2026-07-10');
    $scheduler->transactions()->attach($july_transaction->id, ['sum_to_balance' => true]);

    $year_figures = app(GetsYearAmounts::class)->getYearFiguresByFamily($family, 2026, include_scheduled_transactions: true);

    // July: the scheduler isn't included in July, so the linked transaction keeps counting normally.
    expect($year_figures['months'][7]['outcome'])->toEqual(-100.0);

    // March: the scheduler contributes its own (clamped) final value, unaffected by the July date.
    expect($year_figures['months'][3]['outcome'])->toEqual(-800.0);
});

test('outcome by account and month counts every recorded exit regardless of scheduler links', function () {
    $family = createFamily();
    $account = createAccount($family);

    $scheduler = createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0, '2026-05-01', '2026-05-31', '2026-05-05');
    $transaction = createTransaction($account, TransactionTypes::CREDIT_CARD_PAYMENT, -100.0, '2026-05-10');
    $scheduler->transactions()->attach($transaction->id, ['sum_to_balance' => true]);

    $matrix = app(GetsYearAmounts::class)->getExitsAmountByAccountByMonthOfYearByFamily($family, 2026);

    // The matrix counts the raw transaction in full, even though it's linked to a scheduler
    // that would exclude it from the headline totals this same month.
    expect($matrix[$account->id][5])->toEqual(-100.0);
});

test('an account with no outcome still gets a row', function () {
    $family = createFamily();
    $account = createAccount($family);

    $matrix = app(GetsYearAmounts::class)->getExitsAmountByAccountByMonthOfYearByFamily($family, 2026);

    expect($matrix)->toHaveKey($account->id);
    expect($matrix[$account->id])->toEqual(array_fill_keys(range(1, 12), 0.0));
});

test('it does not run a query per month', function () {
    $family = createFamily();

    foreach (range(1, 3) as $i) {
        $account = createAccount($family);
        createTransaction($account, TransactionTypes::PIX_SENT, -50.0, '2026-0'.$i.'-10');
    }

    foreach (range(1, 5) as $i) {
        createScheduledTransaction($family, TransactionTypes::CREDIT_CARD_PAYMENT, -100.0, '2026-01-01', null, '2026-01-0'.$i);
    }

    foreach (range(1, 3) as $i) {
        createPlannedTransaction($family, FlowTypes::OUTCOME, -200.0, '2026-01-01', null);
    }

    DB::enableQueryLog();
    app(GetsYearAmounts::class)->getYearFiguresByFamily($family, 2026, true, true);
    $query_count = count(DB::getQueryLog());
    DB::flushQueryLog();
    DB::disableQueryLog();

    expect($query_count)->toBeLessThan(20, "Expected a bounded query count, got {$query_count}.");
});
