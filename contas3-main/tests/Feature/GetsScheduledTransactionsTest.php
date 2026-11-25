<?php

namespace Tests\Feature\GetsScheduledTransactionsTest;

use App\Contracts\GetsScheduledTransactions;
use App\Enums\TransactionTypes;
use App\Models\Family;
use App\Models\ScheduledTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function createFamily(): Family
{
    return Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
}

function createScheduledTransaction(Family $family, string $signature, ?string $start_date = null, ?string $end_date = null): ScheduledTransaction
{
    return ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => $signature,
        'description' => 'Test Scheduler',
        'start_date' => $start_date ?? '2026-06-01',
        'end_date' => $end_date,
        'expected_date' => $start_date ?? '2026-06-01',
        'expected_amount' => -500.0,
        'type' => TransactionTypes::CREDIT_CARD_PAYMENT->value,
    ]);
}

test('it returns scheduled transactions active during the month', function () {
    $family = createFamily();

    $active_open_ended = createScheduledTransaction($family, (string) Str::uuid(), '2026-06-01', null);
    $active_bounded = createScheduledTransaction($family, (string) Str::uuid(), '2026-08-01', '2026-08-31');

    $result = app(GetsScheduledTransactions::class)->getScheduledTransactionsByMonthByFamily($family, 8, 2026);

    expect($result)->toHaveCount(2);
    expect($result->pluck('id')->contains($active_open_ended->id))->toBeTrue();
    expect($result->pluck('id')->contains($active_bounded->id))->toBeTrue();
});

test('it excludes scheduled transactions that ended before the target month', function () {
    $family = createFamily();

    createScheduledTransaction($family, (string) Str::uuid(), '2026-06-01', '2026-07-31');

    $result = app(GetsScheduledTransactions::class)->getScheduledTransactionsByMonthByFamily($family, 8, 2026);

    expect($result)->toHaveCount(0);
});

test('it excludes scheduled transactions that start after the target month', function () {
    $family = createFamily();

    createScheduledTransaction($family, (string) Str::uuid(), '2026-09-01', null);

    $result = app(GetsScheduledTransactions::class)->getScheduledTransactionsByMonthByFamily($family, 8, 2026);

    expect($result)->toHaveCount(0);
});

test('it excludes scheduled transactions from other families', function () {
    $family = createFamily();
    $other_family = createFamily();

    createScheduledTransaction($other_family, (string) Str::uuid(), '2026-06-01', null);

    $result = app(GetsScheduledTransactions::class)->getScheduledTransactionsByMonthByFamily($family, 8, 2026);

    expect($result)->toHaveCount(0);
});

test('find scheduled transaction returns the row active in the month', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    $created = createScheduledTransaction($family, $signature, '2026-06-01', null);

    $result = app(GetsScheduledTransactions::class)->findScheduledTransaction($signature, 8, 2026);

    expect($result)->not->toBeNull();
    expect($result->id)->toEqual($created->id);
});

test('find scheduled transaction returns null when signature does not exist', function () {
    $result = app(GetsScheduledTransactions::class)->findScheduledTransaction((string) Str::uuid(), 8, 2026);

    expect($result)->toBeNull();
});

test('find scheduled transaction returns null when not active in the month', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createScheduledTransaction($family, $signature, '2026-06-01', '2026-07-31');

    $result = app(GetsScheduledTransactions::class)->findScheduledTransaction($signature, 8, 2026);

    expect($result)->toBeNull();
});

test('it gets a whole year grouped by the months a row covers', function () {
    $family = createFamily();

    $bounded = createScheduledTransaction($family, (string) Str::uuid(), '2026-04-01', '2026-09-30');

    $by_month = app(GetsScheduledTransactions::class)->getScheduledTransactionsByYearByFamily($family, 2026);

    expect($by_month)->toHaveCount(12);
    expect($by_month->get(3))->toHaveCount(0);
    expect($by_month->get(4)->pluck('id')->contains($bounded->id))->toBeTrue();
    expect($by_month->get(9)->pluck('id')->contains($bounded->id))->toBeTrue();
    expect($by_month->get(10))->toHaveCount(0);
});

test('a month with no covering row is an empty collection', function () {
    $family = createFamily();

    createScheduledTransaction($family, (string) Str::uuid(), '2026-04-01', '2026-09-30');

    $by_month = app(GetsScheduledTransactions::class)->getScheduledTransactionsByYearByFamily($family, 2026);

    expect($by_month->get(1))->toHaveCount(0);
    expect($by_month->get(12))->toHaveCount(0);
});

test('a row that only partially covers a month is not counted for that month', function () {
    $family = createFamily();

    // Hand-craft a start_date mid-month, bypassing the startOfMonth normalization that
    // createScheduledTransaction() / the real create/edit path always applies.
    ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Test Scheduler',
        'start_date' => '2026-03-15',
        'end_date' => null,
        'expected_date' => '2026-03-15',
        'expected_amount' => -500.0,
        'type' => TransactionTypes::CREDIT_CARD_PAYMENT->value,
    ]);

    $by_month = app(GetsScheduledTransactions::class)->getScheduledTransactionsByYearByFamily($family, 2026);

    expect($by_month->get(3))->toHaveCount(0);
    expect($by_month->get(4))->toHaveCount(1);
});

test('a scheduler that spans two years only reports the requested year', function () {
    $family = createFamily();

    createScheduledTransaction($family, (string) Str::uuid(), '2025-01-01', null);

    $by_month_2026 = app(GetsScheduledTransactions::class)->getScheduledTransactionsByYearByFamily($family, 2026);
    $by_month_2027 = app(GetsScheduledTransactions::class)->getScheduledTransactionsByYearByFamily($family, 2027);

    expect($by_month_2026->get(1))->toHaveCount(1);
    expect($by_month_2027->get(12))->toHaveCount(1);
});
