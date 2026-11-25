<?php

namespace Tests\Feature\EditsScheduledTransactionsTest;

use App\Contracts\EditsScheduledTransactions;
use App\Enums\TransactionTypes;
use App\Models\Family;
use App\Models\ScheduledTransaction;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function createFamily(): Family
{
    return Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
}

function createScheduledTransaction(Family $family, string $signature, ?string $start_date = null, ?string $end_date = null, float $expected_amount = -500.0): ScheduledTransaction
{
    return ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => $signature,
        'description' => 'Test Scheduler',
        'start_date' => $start_date ?? '2026-06-01',
        'end_date' => $end_date,
        'expected_date' => $start_date ?? '2026-06-01',
        'expected_amount' => $expected_amount,
        'type' => TransactionTypes::CREDIT_CARD_PAYMENT->value,
    ]);
}

function editInput(Family $family, array $overrides = []): array
{
    return array_merge([
        'family_id' => $family->id,
        'description' => 'Updated Scheduler',
        'start_date' => '2026-06-01',
        'end_date' => null,
        'expected_date' => '2026-08-15',
        'expected_amount' => 900.0,
        'type' => TransactionTypes::CREDIT_CARD_PAYMENT->value,
    ], $overrides);
}

test('edit all time updates every row sharing the signature', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createScheduledTransaction($family, $signature, '2026-06-01', '2026-06-30');
    createScheduledTransaction($family, $signature, '2026-07-01', null);

    app(EditsScheduledTransactions::class)->editAllTimeScheduledTransaction($signature, editInput($family, [
        'description' => 'Rent',
        'expected_amount' => 900.0,
    ]));

    $rows = ScheduledTransaction::where('signature', $signature)->get();

    expect($rows)->toHaveCount(2);
    foreach ($rows as $row) {
        expect($row->description)->toEqual('Rent');
        expect($row->expected_amount)->toEqual(-900.0);
    }
});

test('edit for month and year only updates the isolated month', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createScheduledTransaction($family, $signature, '2026-06-01', '2026-09-30', -500.0);

    $result = app(EditsScheduledTransactions::class)->editScheduledTransactionForMonthAndYear($signature, editInput($family, [
        'description' => 'August Only',
        'expected_amount' => 900.0,
    ]), 8, 2026);

    expect($result->description)->toEqual('August Only');
    expect($result->expected_amount)->toEqual(-900.0);
    expect($result->start_date->equalTo(Carbon::create(2026, 8, 1)))->toBeTrue();
    expect($result->end_date->equalTo(Carbon::create(2026, 8, 31)))->toBeTrue();

    $others = ScheduledTransaction::where('signature', $signature)
        ->where('id', '!=', $result->id)
        ->orderBy('start_date')
        ->get();

    expect($others)->toHaveCount(2);
    expect($others[0]->description)->toEqual('Test Scheduler');
    expect($others[0]->expected_amount)->toEqual(-500.0);
    expect($others[1]->description)->toEqual('Test Scheduler');
    expect($others[1]->expected_amount)->toEqual(-500.0);
});

test('edit for all future months updates target and future rows but not past', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createScheduledTransaction($family, $signature, '2026-06-01', '2026-07-31', -500.0);
    $target = createScheduledTransaction($family, $signature, '2026-08-01', '2026-08-31', -500.0);
    $future = createScheduledTransaction($family, $signature, '2026-09-01', null, -500.0);

    app(EditsScheduledTransactions::class)->editScheduledTransactionForAllFutureMonthsAndYears($signature, editInput($family, [
        'description' => 'Raised Rent',
        'expected_amount' => 900.0,
    ]), 8, 2026);

    $past = ScheduledTransaction::where('signature', $signature)->where('start_date', '2026-06-01')->first();
    expect($past->description)->toEqual('Test Scheduler');
    expect($past->expected_amount)->toEqual(-500.0);

    expect($target->fresh()->description)->toEqual('Raised Rent');
    expect($target->fresh()->expected_amount)->toEqual(-900.0);

    expect($future->fresh()->description)->toEqual('Raised Rent');
    expect($future->fresh()->expected_amount)->toEqual(-900.0);
});
