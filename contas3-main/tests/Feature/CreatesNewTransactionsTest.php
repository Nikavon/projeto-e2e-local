<?php

namespace Tests\Feature\CreatesNewTransactionsTest;

use App\Contracts\CreatesNewTransactions;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use App\Models\Account;
use App\Models\Family;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function createAccount(): Account
{
    $family = Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);

    return Account::create([
        'family_id' => $family->id,
        'bank' => Banks::cases()[0]->value,
        'name' => 'Test Account',
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);
}

test('it creates a transaction and normalizes a positive type amount to be positive', function () {
    $account = createAccount();

    $transaction = app(CreatesNewTransactions::class)->createTransaction([
        'account_id' => $account->id,
        'description' => 'Salary',
        'amount' => -500.0,
        'payment_date' => '2026-08-01',
        'type' => TransactionTypes::PIX_RECEIVED->value,
        'status' => TransactionStatuses::RECEIVED->value,
    ]);

    $this->assertDatabaseHas('transactions', ['id' => $transaction->id]);
    expect($transaction->amount)->toEqual(500.0);
});

test('it creates a transaction and normalizes a negative type amount to be negative', function () {
    $account = createAccount();

    $transaction = app(CreatesNewTransactions::class)->createTransaction([
        'account_id' => $account->id,
        'description' => 'Rent',
        'amount' => 500.0,
        'payment_date' => '2026-08-01',
        'type' => TransactionTypes::PIX_SENT->value,
        'status' => TransactionStatuses::PAID->value,
    ]);

    expect($transaction->amount)->toEqual(-500.0);
});

test('it fails validation when account id does not exist', function () {
    $this->expectException(ValidationException::class);

    app(CreatesNewTransactions::class)->createTransaction([
        'account_id' => 999999,
        'description' => 'Rent',
        'amount' => 500.0,
        'payment_date' => '2026-08-01',
        'type' => TransactionTypes::PIX_SENT->value,
        'status' => TransactionStatuses::PAID->value,
    ]);
});

test('it bulk creates transactions', function () {
    $account = createAccount();

    $transactions = app(CreatesNewTransactions::class)->createTransactions([
        [
            'account_id' => $account->id,
            'description' => 'Rent',
            'amount' => 500.0,
            'payment_date' => '2026-08-01',
            'type' => TransactionTypes::PIX_SENT->value,
            'status' => TransactionStatuses::PAID->value,
        ],
        [
            'account_id' => $account->id,
            'description' => 'Salary',
            'amount' => 1000.0,
            'payment_date' => '2026-08-05',
            'type' => TransactionTypes::PIX_RECEIVED->value,
            'status' => TransactionStatuses::RECEIVED->value,
        ],
    ]);

    expect($transactions)->toHaveCount(2);
    $this->assertDatabaseCount('transactions', 2);
});

test('it rolls back the whole batch when one entry fails validation', function () {
    $account = createAccount();

    try {
        app(CreatesNewTransactions::class)->createTransactions([
            [
                'account_id' => $account->id,
                'description' => 'Rent',
                'amount' => 500.0,
                'payment_date' => '2026-08-01',
                'type' => TransactionTypes::PIX_SENT->value,
                'status' => TransactionStatuses::PAID->value,
            ],
            [
                'account_id' => $account->id,
                'description' => 'Invalid',
                'amount' => 'not-a-number',
                'payment_date' => '2026-08-05',
                'type' => TransactionTypes::PIX_RECEIVED->value,
                'status' => TransactionStatuses::RECEIVED->value,
            ],
        ]);

        $this->fail('Expected a ValidationException to be thrown.');
    } catch (ValidationException) {
        $this->assertDatabaseCount('transactions', 0);
    }
});
