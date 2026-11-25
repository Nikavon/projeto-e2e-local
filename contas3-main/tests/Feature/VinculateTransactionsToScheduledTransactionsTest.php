<?php

namespace Tests\Feature\VinculateTransactionsToScheduledTransactionsTest;

use App\Contracts\VinculateTransactionsToScheduledTransactions;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use App\Models\Account;
use App\Models\Family;
use App\Models\ScheduledTransaction;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

function createTransaction(Account $account): Transaction
{
    return Transaction::create([
        'account_id' => $account->id,
        'description' => 'Test Transaction',
        'type' => TransactionTypes::DEBIT_CARD_PAYMENT->value,
        'amount' => -200.0,
        'status' => TransactionStatuses::PAID->value,
        'payment_date' => '2026-08-10',
    ]);
}

function createScheduledTransaction(Family $family, ?string $start_date = null, ?string $end_date = null): ScheduledTransaction
{
    return ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Test Scheduler',
        'start_date' => $start_date ?? '2026-08-01',
        'end_date' => $end_date,
        'expected_date' => $start_date ?? '2026-08-01',
        'expected_amount' => -800.0,
        'type' => TransactionTypes::CREDIT_CARD_PAYMENT->value,
    ]);
}

test('it attaches the transaction to the scheduled transaction when it already matches the month', function () {
    $family = createFamily();
    $account = createAccount($family);
    $transaction = createTransaction($account);
    $scheduled_transaction = createScheduledTransaction($family, '2026-08-01', '2026-08-31');

    app(VinculateTransactionsToScheduledTransactions::class)->attachTransactionToScheduledTransaction(
        $transaction,
        $scheduled_transaction,
        8,
        2026,
    );

    $this->assertDatabaseHas('transaction_sync_with_schedulers', [
        'transaction_id' => $transaction->id,
        'scheduled_transaction_id' => $scheduled_transaction->id,
        'sum_to_balance' => true,
    ]);
});

test('it respects sum to balance false when given', function () {
    $family = createFamily();
    $account = createAccount($family);
    $transaction = createTransaction($account);
    $scheduled_transaction = createScheduledTransaction($family, '2026-08-01', '2026-08-31');

    app(VinculateTransactionsToScheduledTransactions::class)->attachTransactionToScheduledTransaction(
        $transaction,
        $scheduled_transaction,
        8,
        2026,
        false,
    );

    $this->assertDatabaseHas('transaction_sync_with_schedulers', [
        'transaction_id' => $transaction->id,
        'scheduled_transaction_id' => $scheduled_transaction->id,
        'sum_to_balance' => false,
    ]);
});

test('it isolates the month before attaching when the scheduled transaction spans multiple months', function () {
    $family = createFamily();
    $account = createAccount($family);
    $transaction = createTransaction($account);
    $scheduled_transaction = createScheduledTransaction($family, '2026-06-01', '2026-09-30');

    app(VinculateTransactionsToScheduledTransactions::class)->attachTransactionToScheduledTransaction(
        $transaction,
        $scheduled_transaction,
        8,
        2026,
    );

    $linked_id = DB::table('transaction_sync_with_schedulers')->where('transaction_id', $transaction->id)->value('scheduled_transaction_id');
    expect($linked_id)->not->toBeNull();

    $linked_scheduled_transaction = ScheduledTransaction::find($linked_id);
    expect($linked_scheduled_transaction->start_date->equalTo(Carbon::create(2026, 8, 1)))->toBeTrue();
    expect($linked_scheduled_transaction->end_date->equalTo(Carbon::create(2026, 8, 31)))->toBeTrue();

    // Isolation should have produced 3 rows total for the signature: past, target, future.
    expect(ScheduledTransaction::where('signature', $scheduled_transaction->signature)->get())->toHaveCount(3);
});

test('it detaches the transaction from the given scheduled transaction', function () {
    $family = createFamily();
    $account = createAccount($family);
    $transaction = createTransaction($account);
    $scheduled_transaction = createScheduledTransaction($family, '2026-08-01', '2026-08-31');

    app(VinculateTransactionsToScheduledTransactions::class)->attachTransactionToScheduledTransaction(
        $transaction,
        $scheduled_transaction,
        8,
        2026,
    );
    $this->assertDatabaseHas('transaction_sync_with_schedulers', [
        'transaction_id' => $transaction->id,
        'scheduled_transaction_id' => $scheduled_transaction->id,
    ]);

    app(VinculateTransactionsToScheduledTransactions::class)->detachTransactionFromScheduledTransaction($transaction, $scheduled_transaction);

    $this->assertDatabaseMissing('transaction_sync_with_schedulers', [
        'transaction_id' => $transaction->id,
        'scheduled_transaction_id' => $scheduled_transaction->id,
    ]);
});

test('it allows attaching the same transaction to more than one scheduled transaction', function () {
    $family = createFamily();
    $account = createAccount($family);
    $transaction = createTransaction($account);
    $first_scheduled_transaction = createScheduledTransaction($family, '2026-08-01', '2026-08-31');
    $second_scheduled_transaction = createScheduledTransaction($family, '2026-08-01', '2026-08-31');

    app(VinculateTransactionsToScheduledTransactions::class)->attachTransactionToScheduledTransaction($transaction, $first_scheduled_transaction, 8, 2026);
    app(VinculateTransactionsToScheduledTransactions::class)->attachTransactionToScheduledTransaction($transaction, $second_scheduled_transaction, 8, 2026);

    expect($transaction->fresh()->scheduled_transactions)->toHaveCount(2);
});

test('it updates the flag instead of duplicating when attaching the same pair twice', function () {
    $family = createFamily();
    $account = createAccount($family);
    $transaction = createTransaction($account);
    $scheduled_transaction = createScheduledTransaction($family, '2026-08-01', '2026-08-31');

    app(VinculateTransactionsToScheduledTransactions::class)->attachTransactionToScheduledTransaction($transaction, $scheduled_transaction, 8, 2026, true);
    app(VinculateTransactionsToScheduledTransactions::class)->attachTransactionToScheduledTransaction($transaction, $scheduled_transaction, 8, 2026, false);

    expect(DB::table('transaction_sync_with_schedulers')->where([
        'transaction_id' => $transaction->id,
        'scheduled_transaction_id' => $scheduled_transaction->id,
    ])->get())->toHaveCount(1);
    $this->assertDatabaseHas('transaction_sync_with_schedulers', [
        'transaction_id' => $transaction->id,
        'scheduled_transaction_id' => $scheduled_transaction->id,
        'sum_to_balance' => false,
    ]);
});
