<?php

namespace Tests\Feature\GetsScheduledTransactionYearSummariesTest;

use App\Contracts\EditsScheduledTransactions;
use App\Contracts\GetsScheduledTransactionYearSummaries;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Enums\ScheduledTransactionPaymentStatuses;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use App\Models\Account;
use App\Models\Family;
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

function createScheduledTransaction(Family $family, string $signature, string $start_date, ?string $end_date, string $expected_date, float $expected_amount = -500.0): ScheduledTransaction
{
    return ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => $signature,
        'description' => 'Test Scheduler',
        'start_date' => $start_date,
        'end_date' => $end_date,
        'expected_date' => $expected_date,
        'expected_amount' => $expected_amount,
        'type' => TransactionTypes::CREDIT_CARD_PAYMENT->value,
    ]);
}

function editInput(Family $family, array $overrides = []): array
{
    return array_merge([
        'family_id' => $family->id,
        'description' => 'Updated Scheduler',
        'start_date' => '2026-01-01',
        'end_date' => null,
        'expected_date' => '2026-06-05',
        'expected_amount' => 900.0,
        'type' => TransactionTypes::CREDIT_CARD_PAYMENT->value,
    ], $overrides);
}

test('an isolated month is grouped with its siblings by signature', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createScheduledTransaction($family, $signature, '2026-01-01', null, '2026-01-05', -500.0);

    // This genuinely splits the single row into three: Jan-May, June (edited), Jul-Dec.
    app(EditsScheduledTransactions::class)->editScheduledTransactionForMonthAndYear($signature, editInput($family, [
        'description' => 'June Only',
        'expected_amount' => -900.0,
    ]), 6, 2026);

    $summaries = app(GetsScheduledTransactionYearSummaries::class)->getScheduledTransactionYearSummariesByFamily($family, 2026, Carbon::create(2026, 12, 31));

    expect($summaries)->toHaveCount(1);
    $summary = $summaries->first();

    expect($summary['months'][5]['expected_amount'])->toEqual(-500.0);
    expect($summary['months'][6]['expected_amount'])->toEqual(-900.0);
    expect($summary['months'][6]['scheduled_transaction']->description)->toEqual('June Only');
    expect($summary['months'][7]['expected_amount'])->toEqual(-500.0);

    expect($summary['total_expected_amount'])->toEqualWithDelta(11 * -500.0 + -900.0, 0.001);

    // Top-level fields come from the row covering the latest month (December), unaffected
    // by the June-only edit.
    expect($summary['description'])->toEqual('Test Scheduler');
    expect($summary['expected_amount'])->toEqual(-500.0);
});

test('a month with no covering row is null', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createScheduledTransaction($family, $signature, '2026-04-01', '2026-09-30', '2026-04-05');

    $summaries = app(GetsScheduledTransactionYearSummaries::class)->getScheduledTransactionYearSummariesByFamily($family, 2026, Carbon::create(2026, 12, 31));
    $summary = $summaries->first();

    foreach ([1, 2, 3, 10, 11, 12] as $month) {
        expect($summary['months'][$month])->toBeNull("month {$month} should be null");
    }

    foreach (range(4, 9) as $month) {
        expect($summary['months'][$month])->not->toBeNull("month {$month} should not be null");
    }
});

test('a row that only partially covers a month is not counted for that month', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    // Hand-crafted mid-month start_date, bypassing the startOfMonth normalization the real
    // create/edit path always applies.
    ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => $signature,
        'description' => 'Test Scheduler',
        'start_date' => '2026-03-15',
        'end_date' => null,
        'expected_date' => '2026-03-15',
        'expected_amount' => -500.0,
        'type' => TransactionTypes::CREDIT_CARD_PAYMENT->value,
    ]);

    $summaries = app(GetsScheduledTransactionYearSummaries::class)->getScheduledTransactionYearSummariesByFamily($family, 2026, Carbon::create(2026, 12, 31));
    $summary = $summaries->first();

    expect($summary['months'][3])->toBeNull();
    expect($summary['months'][4])->not->toBeNull();
});

test('past months without a payment are overdue and future months are pending', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createScheduledTransaction($family, $signature, '2026-01-01', null, '2026-01-05');

    $summaries = app(GetsScheduledTransactionYearSummaries::class)->getScheduledTransactionYearSummariesByFamily($family, 2026, Carbon::create(2026, 9, 15));
    $summary = $summaries->first();

    // Due day is the 5th of every month: months 1-9 have already passed their due date by
    // Sep 15, months 10-12 haven't.
    foreach (range(1, 9) as $month) {
        expect($summary['months'][$month]['status'])->toEqual(ScheduledTransactionPaymentStatuses::OVERDUE, "month {$month} should be overdue");
    }
    foreach (range(10, 12) as $month) {
        expect($summary['months'][$month]['status'])->toEqual(ScheduledTransactionPaymentStatuses::PENDING, "month {$month} should be pending");
    }

    expect($summary['status_counts']['overdue'])->toEqual(9);
    expect($summary['status_counts']['pending'])->toEqual(3);
});

test('a scheduler due on the 31st is not pushed into march in february', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createScheduledTransaction($family, $signature, '2026-01-01', null, '2026-01-31');

    $summaries = app(GetsScheduledTransactionYearSummaries::class)->getScheduledTransactionYearSummariesByFamily($family, 2026, Carbon::create(2026, 3, 1));
    $summary = $summaries->first();

    // Without the day clamp, Feb 31 overflows to Mar 2/3, which would read as not yet due.
    expect($summary['months'][2]['status'])->toEqual(ScheduledTransactionPaymentStatuses::OVERDUE);
});

test('the final value reflects linked transactions while the expected amount stays original', function () {
    $family = createFamily();
    $account = Account::create([
        'family_id' => $family->id,
        'bank' => Banks::cases()[0]->value,
        'name' => 'Test Account',
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);
    $scheduler = createScheduledTransaction($family, (string) Str::uuid(), '2026-01-01', '2026-01-31', '2026-01-05', 400.0);
    $scheduler->update(['type' => TransactionTypes::PIX_RECEIVED->value]);

    $transaction = Transaction::create([
        'account_id' => $account->id,
        'description' => 'Opposite direction',
        'type' => TransactionTypes::CREDIT_CARD_PAYMENT->value,
        'amount' => -50.0,
        'status' => TransactionStatuses::PAID->value,
        'payment_date' => '2026-01-10',
    ]);
    $scheduler->transactions()->attach($transaction->id, ['sum_to_balance' => true]);

    $summary = app(GetsScheduledTransactionYearSummaries::class)->getScheduledTransactionYearSummariesByFamily($family, 2026, Carbon::create(2026, 12, 31))->first();

    expect($summary['months'][1]['expected_amount'])->toEqual(400.0);
    expect($summary['months'][1]['final_value'])->toEqual(450.0);
    expect($summary['final_value'])->toEqual(450.0);
    expect($summary['total_final_value'])->toEqual(450.0);
});

test('a scheduler that spans two years only reports the requested year', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createScheduledTransaction($family, $signature, '2025-01-01', null, '2025-01-05');

    $summary_2026 = app(GetsScheduledTransactionYearSummaries::class)->getScheduledTransactionYearSummariesByFamily($family, 2026, Carbon::create(2026, 12, 31))->first();
    $summary_2027 = app(GetsScheduledTransactionYearSummaries::class)->getScheduledTransactionYearSummariesByFamily($family, 2027, Carbon::create(2027, 12, 31))->first();

    expect(array_filter($summary_2026['months']))->toHaveCount(12);
    expect(array_filter($summary_2027['months']))->toHaveCount(12);
});
