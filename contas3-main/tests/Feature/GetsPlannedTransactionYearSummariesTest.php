<?php

namespace Tests\Feature\GetsPlannedTransactionYearSummariesTest;

use App\Contracts\EditsPlannedTransactions;
use App\Contracts\GetsPlannedTransactionYearSummaries;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Enums\FlowTypes;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use App\Models\Account;
use App\Models\Family;
use App\Models\PlannedTransaction;
use App\Models\Transaction;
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

function createPlannedTransaction(Family $family, string $signature, string $start_date, ?string $end_date, float $expected_amount = -500.0): PlannedTransaction
{
    return PlannedTransaction::create([
        'family_id' => $family->id,
        'signature' => $signature,
        'description' => 'Test Planned Transaction',
        'start_date' => $start_date,
        'end_date' => $end_date,
        'expected_amount' => $expected_amount,
        'type' => FlowTypes::OUTCOME->value,
    ]);
}

function editInput(Family $family, array $overrides = []): array
{
    return array_merge([
        'family_id' => $family->id,
        'description' => 'Updated Planned Transaction',
        'start_date' => '2026-01-01',
        'end_date' => null,
        'expected_amount' => 900.0,
        'type' => FlowTypes::OUTCOME->value,
    ], $overrides);
}

test('an isolated month is grouped with its siblings by signature', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createPlannedTransaction($family, $signature, '2026-01-01', null, -500.0);

    // This genuinely splits the single row into three: Jan-May, June (edited), Jul-Dec.
    app(EditsPlannedTransactions::class)->editPlannedTransactionForMonthAndYear($signature, editInput($family, [
        'description' => 'June Only',
        'expected_amount' => -900.0,
    ]), 6, 2026);

    $summaries = app(GetsPlannedTransactionYearSummaries::class)->getPlannedTransactionYearSummariesByFamily($family, 2026);

    expect($summaries)->toHaveCount(1);
    $summary = $summaries->first();

    expect($summary['months'][5]['planned'])->toEqual(-500.0);
    expect($summary['months'][6]['planned'])->toEqual(-900.0);
    expect($summary['months'][6]['planned_transaction']->description)->toEqual('June Only');
    expect($summary['months'][7]['planned'])->toEqual(-500.0);

    expect($summary['total_planned'])->toEqualWithDelta(11 * -500.0 + -900.0, 0.001);

    // Top-level fields come from the row covering the latest month (December), unaffected
    // by the June-only edit.
    expect($summary['description'])->toEqual('Test Planned Transaction');
    expect($summary['expected_amount'])->toEqual(-500.0);
});

test('a month with no covering row is null', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createPlannedTransaction($family, $signature, '2026-04-01', '2026-09-30');

    $summary = app(GetsPlannedTransactionYearSummaries::class)->getPlannedTransactionYearSummariesByFamily($family, 2026)->first();

    foreach ([1, 2, 3, 10, 11, 12] as $month) {
        expect($summary['months'][$month])->toBeNull("month {$month} should be null");
    }
    foreach (range(4, 9) as $month) {
        expect($summary['months'][$month])->not->toBeNull("month {$month} should not be null");
    }
});

test('actual is the unclamped linked transaction sum not the final value', function () {
    $family = createFamily();
    $account = createAccount($family);
    $signature = (string) Str::uuid();

    $planning = createPlannedTransaction($family, $signature, '2026-01-01', null, -1000.0);

    $transaction = Transaction::create([
        'account_id' => $account->id,
        'description' => 'Test Transaction',
        'type' => TransactionTypes::DEBIT_CARD_PAYMENT->value,
        'amount' => -300.0,
        'status' => TransactionStatuses::PAID->value,
        'payment_date' => '2026-05-10',
    ]);
    $planning->transactions()->attach($transaction->id, ['sum_to_balance' => true]);

    $summary = app(GetsPlannedTransactionYearSummaries::class)->getPlannedTransactionYearSummariesByFamily($family, 2026)->first();

    // Actual is the real -300 spent so far, not the -1000 final/clamped value - otherwise
    // every planning would read as 100% spent from the moment it's created. The row is a
    // single unsplit occurrence covering the whole year, so every one of the 12 months it
    // covers reports that same row's actual value.
    expect($summary['months'][5]['actual'])->toEqual(-300.0);
    expect($summary['total_actual'])->toEqualWithDelta(12 * -300.0, 0.001);
});

test('a planning with no linked transactions reports zero actual', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createPlannedTransaction($family, $signature, '2026-01-01', null, -1000.0);

    $summary = app(GetsPlannedTransactionYearSummaries::class)->getPlannedTransactionYearSummariesByFamily($family, 2026)->first();

    expect($summary['months'][3]['actual'])->toEqual(0.0);
    expect($summary['total_actual'])->toEqual(0.0);
});

test('a transaction linked with sum to balance false does not count as actual', function () {
    $family = createFamily();
    $account = createAccount($family);
    $signature = (string) Str::uuid();

    $planning = createPlannedTransaction($family, $signature, '2026-01-01', null, -1000.0);

    $transaction = Transaction::create([
        'account_id' => $account->id,
        'description' => 'Test Transaction',
        'type' => TransactionTypes::DEBIT_CARD_PAYMENT->value,
        'amount' => -300.0,
        'status' => TransactionStatuses::PAID->value,
        'payment_date' => '2026-05-10',
    ]);
    $planning->transactions()->attach($transaction->id, ['sum_to_balance' => false]);

    $summary = app(GetsPlannedTransactionYearSummaries::class)->getPlannedTransactionYearSummariesByFamily($family, 2026)->first();

    expect($summary['months'][5]['actual'])->toEqual(0.0);
});
