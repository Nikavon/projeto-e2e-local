<?php

namespace Tests\Feature\RemovesDuplicatedTransactionsTest;

use App\Contracts\RemovesDuplicatedTransactions;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use App\Models\Account;
use App\Models\Family;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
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

function persistTransaction(Account $account, string $import_hash): Transaction
{
    return Transaction::create([
        'account_id' => $account->id,
        'description' => 'Existing Transaction',
        'amount' => -100.0,
        'payment_date' => '2026-08-01',
        'type' => TransactionTypes::PIX_SENT->value,
        'status' => TransactionStatuses::PAID->value,
        'import_hash' => $import_hash,
    ]);
}

function makeInMemoryTransaction(Account $account, ?string $import_hash): Transaction
{
    return new Transaction([
        'account_id' => $account->id,
        'description' => 'Imported Transaction',
        'amount' => -100.0,
        'payment_date' => '2026-08-01',
        'type' => TransactionTypes::PIX_SENT->value,
        'status' => TransactionStatuses::PAID->value,
        'import_hash' => $import_hash,
    ]);
}

test('it removes transactions whose import hash already exists', function () {
    $account = createAccount();
    persistTransaction($account, 'existing-hash');

    $duplicate = makeInMemoryTransaction($account, 'existing-hash');
    $unique = makeInMemoryTransaction($account, 'unique-hash');

    $result = app(RemovesDuplicatedTransactions::class)->removeDuplicateTransactions(new Collection([$duplicate, $unique]));

    expect($result)->toHaveCount(1);
    expect($result->first()->import_hash)->toEqual('unique-hash');
});

test('it keeps all transactions when none exist in the database yet', function () {
    $account = createAccount();

    $first = makeInMemoryTransaction($account, 'hash-a');
    $second = makeInMemoryTransaction($account, 'hash-b');

    $result = app(RemovesDuplicatedTransactions::class)->removeDuplicateTransactions(new Collection([$first, $second]));

    expect($result)->toHaveCount(2);
});

test('it keeps transactions with a null import hash', function () {
    $account = createAccount();

    $withoutHash = makeInMemoryTransaction($account, null);

    $result = app(RemovesDuplicatedTransactions::class)->removeDuplicateTransactions(new Collection([$withoutHash]));

    expect($result)->toHaveCount(1);
});
