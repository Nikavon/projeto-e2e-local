<?php

namespace Tests\Feature\CreatesNewScheduledTransactionsTest;

use App\Contracts\CreatesNewScheduledTransactions;
use App\Enums\TransactionTypes;
use App\Models\Family;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function createFamily(): Family
{
    return Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
}

function validInput(Family $family, array $overrides = []): array
{
    return array_merge([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Test Scheduler',
        'start_date' => '2026-08-15',
        'end_date' => '2026-08-20',
        'expected_date' => '2026-08-15',
        'expected_amount' => 500.0,
        'type' => TransactionTypes::CREDIT_CARD_PAYMENT->value,
    ], $overrides);
}

test('it normalizes the start and end dates to the full month', function () {
    $family = createFamily();

    $result = app(CreatesNewScheduledTransactions::class)->createScheduledTransaction(
        validInput($family)
    );

    expect($result->start_date->equalTo(Carbon::create(2026, 8, 1)))->toBeTrue();
    expect($result->end_date->equalTo(Carbon::create(2026, 8, 31)))->toBeTrue();
});

test('it allows a null end date', function () {
    $family = createFamily();

    $result = app(CreatesNewScheduledTransactions::class)->createScheduledTransaction(
        validInput($family, ['end_date' => null])
    );

    expect($result->end_date)->toBeNull();
});

test('it converts the expected amount to negative for negative types', function () {
    $family = createFamily();

    $result = app(CreatesNewScheduledTransactions::class)->createScheduledTransaction(
        validInput($family, ['type' => TransactionTypes::CREDIT_CARD_PAYMENT->value, 'expected_amount' => 500.0])
    );

    expect($result->expected_amount)->toEqual(-500.0);
});

test('it converts the expected amount to positive for positive types', function () {
    $family = createFamily();

    $result = app(CreatesNewScheduledTransactions::class)->createScheduledTransaction(
        validInput($family, ['type' => TransactionTypes::PIX_RECEIVED->value, 'expected_amount' => -500.0])
    );

    expect($result->expected_amount)->toEqual(500.0);
});

test('it fails validation when required fields are missing', function () {
    $this->expectException(ValidationException::class);

    app(CreatesNewScheduledTransactions::class)->createScheduledTransaction([]);
});

test('it fails validation when end date is before start date', function () {
    $family = createFamily();

    $this->expectException(ValidationException::class);

    app(CreatesNewScheduledTransactions::class)->createScheduledTransaction(
        validInput($family, ['start_date' => '2026-08-15', 'end_date' => '2026-08-01'])
    );
});
