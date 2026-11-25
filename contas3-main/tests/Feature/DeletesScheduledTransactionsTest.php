<?php

namespace Tests\Feature\DeletesScheduledTransactionsTest;

use App\Contracts\DeletesScheduledTransactions;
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

test('it deletes every scheduled transaction sharing the signature', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createScheduledTransaction($family, $signature, '2026-06-01', '2026-06-30');
    createScheduledTransaction($family, $signature, '2026-07-01', null);

    app(DeletesScheduledTransactions::class)->deleteAllTimeScheduledTransaction($signature);

    expect(ScheduledTransaction::where('signature', $signature)->get())->toHaveCount(0);
});

test('it does not delete scheduled transactions of other signatures', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();
    $other_signature = (string) Str::uuid();

    createScheduledTransaction($family, $signature, '2026-06-01', null);
    createScheduledTransaction($family, $other_signature, '2026-06-01', null);

    app(DeletesScheduledTransactions::class)->deleteAllTimeScheduledTransaction($signature);

    expect(ScheduledTransaction::where('signature', $signature)->get())->toHaveCount(0);
    expect(ScheduledTransaction::where('signature', $other_signature)->get())->toHaveCount(1);
});

test('it deletes only the isolated month leaving past and future rows intact', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    // A single scheduled transaction spanning June through September.
    createScheduledTransaction($family, $signature, '2026-06-01', '2026-09-30');

    app(DeletesScheduledTransactions::class)->deleteScheduledTransactionForMonthAndYear($signature, 8, 2026);

    $remaining = ScheduledTransaction::where('signature', $signature)->orderBy('start_date')->get();

    expect($remaining)->toHaveCount(2);

    expect($remaining[0]->start_date->equalTo(Carbon::create(2026, 6, 1)))->toBeTrue();
    expect($remaining[0]->end_date->equalTo(Carbon::create(2026, 7, 31)))->toBeTrue();

    expect($remaining[1]->start_date->equalTo(Carbon::create(2026, 9, 1)))->toBeTrue();
    expect($remaining[1]->end_date->equalTo(Carbon::create(2026, 9, 30)))->toBeTrue();
});

test('it deletes the only row when it already matches the target month exactly', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createScheduledTransaction($family, $signature, '2026-08-01', '2026-08-31');

    app(DeletesScheduledTransactions::class)->deleteScheduledTransactionForMonthAndYear($signature, 8, 2026);

    expect(ScheduledTransaction::where('signature', $signature)->get())->toHaveCount(0);
});

test('it truncates the end date to the end of the previous month when no end date exists', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createScheduledTransaction($family, $signature, '2026-06-01', null);

    app(DeletesScheduledTransactions::class)->deleteScheduledTransactionForAllFutureMonthsAndYears($signature, 8, 2026);

    $remaining = ScheduledTransaction::where('signature', $signature)->get();

    expect($remaining)->toHaveCount(1);
    expect($remaining[0]->end_date->equalTo(Carbon::create(2026, 7, 31)))->toBeTrue();
});

test('it removes future rows starting after the target month', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    // Two separate rows for the same signature: one covering the target month, one starting after it.
    createScheduledTransaction($family, $signature, '2026-06-01', '2026-08-31');
    createScheduledTransaction($family, $signature, '2026-09-01', null);

    app(DeletesScheduledTransactions::class)->deleteScheduledTransactionForAllFutureMonthsAndYears($signature, 8, 2026);

    $remaining = ScheduledTransaction::where('signature', $signature)->orderBy('start_date')->get();

    expect($remaining)->toHaveCount(1);
    expect($remaining[0]->start_date->equalTo(Carbon::create(2026, 6, 1)))->toBeTrue();
    expect($remaining[0]->end_date->equalTo(Carbon::create(2026, 7, 31)))->toBeTrue();
});

test('it deletes the row instead of truncating when it starts in the target month and never ends', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createScheduledTransaction($family, $signature, '2026-08-01', null);

    app(DeletesScheduledTransactions::class)->deleteScheduledTransactionForAllFutureMonthsAndYears($signature, 8, 2026);

    expect(ScheduledTransaction::where('signature', $signature)->get())->toHaveCount(0);
});

test('it deletes the row instead of truncating when it starts in the target month and is bounded', function () {
    $family = createFamily();
    $signature = (string) Str::uuid();

    createScheduledTransaction($family, $signature, '2026-08-01', '2026-12-31');

    app(DeletesScheduledTransactions::class)->deleteScheduledTransactionForAllFutureMonthsAndYears($signature, 8, 2026);

    expect(ScheduledTransaction::where('signature', $signature)->get())->toHaveCount(0);
});
