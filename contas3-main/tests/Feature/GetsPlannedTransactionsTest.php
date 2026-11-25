<?php

namespace Tests\Feature\GetsPlannedTransactionsTest;

use App\Contracts\GetsPlannedTransactions;
use App\Enums\FlowTypes;
use App\Models\Family;
use App\Models\PlannedTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function createFamily(): Family
{
    return Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
}

function createPlannedTransaction(Family $family, string $signature, ?string $start_date = null, ?string $end_date = null): PlannedTransaction
{
    return PlannedTransaction::create([
        'family_id' => $family->id,
        'signature' => $signature,
        'description' => 'Test Planned Transaction',
        'start_date' => $start_date ?? '2026-06-01',
        'end_date' => $end_date,
        'expected_amount' => -500.0,
        'type' => FlowTypes::OUTCOME->value,
    ]);
}

test('it returns planned transactions active during the month', function () {
    $family = createFamily();

    $active_open_ended = createPlannedTransaction($family, (string) Str::uuid(), '2026-06-01', null);
    $active_bounded = createPlannedTransaction($family, (string) Str::uuid(), '2026-08-01', '2026-08-31');

    $result = app(GetsPlannedTransactions::class)->getPlannedTransactionsByMonthByFamily($family, 8, 2026);

    expect($result)->toHaveCount(2);
    expect($result->pluck('id')->contains($active_open_ended->id))->toBeTrue();
    expect($result->pluck('id')->contains($active_bounded->id))->toBeTrue();
});

test('it excludes planned transactions that ended before the target month', function () {
    $family = createFamily();

    createPlannedTransaction($family, (string) Str::uuid(), '2026-06-01', '2026-07-31');

    $result = app(GetsPlannedTransactions::class)->getPlannedTransactionsByMonthByFamily($family, 8, 2026);

    expect($result)->toHaveCount(0);
});

test('it excludes planned transactions that start after the target month', function () {
    $family = createFamily();

    createPlannedTransaction($family, (string) Str::uuid(), '2026-09-01', null);

    $result = app(GetsPlannedTransactions::class)->getPlannedTransactionsByMonthByFamily($family, 8, 2026);

    expect($result)->toHaveCount(0);
});

test('it excludes planned transactions from other families', function () {
    $family = createFamily();
    $other_family = createFamily();

    createPlannedTransaction($other_family, (string) Str::uuid(), '2026-06-01', null);

    $result = app(GetsPlannedTransactions::class)->getPlannedTransactionsByMonthByFamily($family, 8, 2026);

    expect($result)->toHaveCount(0);
});

test('find planned transaction returns the row active in the month', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    $created = createPlannedTransaction($family, $signature, '2026-06-01', null);

    $result = app(GetsPlannedTransactions::class)->findPlannedTransaction($signature, 8, 2026);

    expect($result)->not->toBeNull();
    expect($result->id)->toEqual($created->id);
});

test('find planned transaction returns null when signature does not exist', function () {
    $result = app(GetsPlannedTransactions::class)->findPlannedTransaction((string) Str::uuid(), 8, 2026);

    expect($result)->toBeNull();
});

test('find planned transaction returns null when not active in the month', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createPlannedTransaction($family, $signature, '2026-06-01', '2026-07-31');

    $result = app(GetsPlannedTransactions::class)->findPlannedTransaction($signature, 8, 2026);

    expect($result)->toBeNull();
});

test('it gets a whole year grouped by the months a row covers', function () {
    $family = createFamily();

    $bounded = createPlannedTransaction($family, (string) Str::uuid(), '2026-04-01', '2026-09-30');

    $by_month = app(GetsPlannedTransactions::class)->getPlannedTransactionsByYearByFamily($family, 2026);

    expect($by_month)->toHaveCount(12);
    expect($by_month->get(3))->toHaveCount(0);
    expect($by_month->get(4)->pluck('id')->contains($bounded->id))->toBeTrue();
    expect($by_month->get(9)->pluck('id')->contains($bounded->id))->toBeTrue();
    expect($by_month->get(10))->toHaveCount(0);
});

test('a row that only partially covers a month is not counted for that month', function () {
    $family = createFamily();

    PlannedTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Test Planned Transaction',
        'start_date' => '2026-03-15',
        'end_date' => null,
        'expected_amount' => -500.0,
        'type' => FlowTypes::OUTCOME->value,
    ]);

    $by_month = app(GetsPlannedTransactions::class)->getPlannedTransactionsByYearByFamily($family, 2026);

    expect($by_month->get(3))->toHaveCount(0);
    expect($by_month->get(4))->toHaveCount(1);
});
