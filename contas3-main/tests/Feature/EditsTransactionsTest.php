<?php

namespace Tests\Feature\EditsTransactionsTest;

use App\Contracts\EditsTransactions;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use App\Models\Account;
use App\Models\Family;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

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

function createTransaction(Account $account, TransactionTypes $type, float $amount): Transaction
{
    return Transaction::create([
        'account_id' => $account->id,
        'description' => 'Original',
        'amount' => $amount,
        'payment_date' => '2026-08-01',
        'type' => $type->value,
        'status' => TransactionStatuses::PAID->value,
    ]);
}

test('it edits a transaction and renormalizes the amount sign on type change', function () {
    $account = createAccount();
    $transaction = createTransaction($account, TransactionTypes::PIX_SENT, -100.0);

    $updated = app(EditsTransactions::class)->editTransaction([
        'id' => $transaction->id,
        'account_id' => $account->id,
        'description' => 'Updated',
        'amount' => 250.0,
        'payment_date' => '2026-08-02',
        'type' => TransactionTypes::PIX_RECEIVED->value,
        'status' => TransactionStatuses::RECEIVED->value,
    ]);

    expect($updated->description)->toEqual('Updated');
    expect($updated->amount)->toEqual(250.0);
    expect($updated->type)->toEqual(TransactionTypes::PIX_RECEIVED);
});

test('it splits a transaction into multiple transactions and deletes the original', function () {
    $account = createAccount();
    $transaction = createTransaction($account, TransactionTypes::PIX_SENT, -300.0);

    $split = app(EditsTransactions::class)->splitTransaction($transaction, [
        ['description' => 'Part A', 'amount' => 100.0],
        ['description' => 'Part B', 'amount' => 200.0],
    ]);

    expect($split)->toHaveCount(2);
    expect($split[0]->amount)->toEqual(-100.0);
    expect($split[1]->amount)->toEqual(-200.0);
    expect($split[0]->account_id)->toEqual($account->id);
    expect($split[0]->type)->toEqual(TransactionTypes::PIX_SENT);
    $this->assertSoftDeleted('transactions', ['id' => $transaction->id]);
});
