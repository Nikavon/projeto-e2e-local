<?php

namespace Tests\Feature\DeletesTransactionsTest;

use App\Contracts\DeletesTransactions;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use App\Models\Account;
use App\Models\Family;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function createTransaction(): Transaction
{
    $family = Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
    $account = Account::create([
        'family_id' => $family->id,
        'bank' => Banks::cases()[0]->value,
        'name' => 'Test Account',
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);

    return Transaction::create([
        'account_id' => $account->id,
        'description' => 'Test Transaction',
        'amount' => -100.0,
        'payment_date' => '2026-08-01',
        'type' => TransactionTypes::PIX_SENT->value,
        'status' => TransactionStatuses::PAID->value,
    ]);
}

test('it soft deletes a transaction', function () {
    $transaction = createTransaction();

    app(DeletesTransactions::class)->deleteTransaction($transaction->id);

    $this->assertSoftDeleted('transactions', ['id' => $transaction->id]);
});

test('it throws an exception when the transaction does not exist', function () {
    $this->expectException(ModelNotFoundException::class);

    app(DeletesTransactions::class)->deleteTransaction(999999);
});
