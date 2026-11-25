<?php

namespace Tests\Feature\VinculateTransactionsToPlannedTransactionsTest;

use App\Contracts\VinculateTransactionsToPlannedTransactions;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Enums\FlowTypes;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use App\Models\Account;
use App\Models\Family;
use App\Models\PlannedTransaction;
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

function createPlannedTransaction(Family $family, ?string $start_date = null, ?string $end_date = null): PlannedTransaction
{
    return PlannedTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Test Planned Transaction',
        'start_date' => $start_date ?? '2026-08-01',
        'end_date' => $end_date,
        'expected_amount' => -800.0,
        'type' => FlowTypes::OUTCOME->value,
    ]);
}

test('it attaches the transaction to the planned transaction when it already matches the month', function () {
    $family = createFamily();
    $account = createAccount($family);
    $transaction = createTransaction($account);
    $planned_transaction = createPlannedTransaction($family, '2026-08-01', '2026-08-31');

    app(VinculateTransactionsToPlannedTransactions::class)->attachTransactionToPlannedTransaction(
        $transaction,
        $planned_transaction,
        8,
        2026,
    );

    $this->assertDatabaseHas('transaction_sync_with_plannings', [
        'transaction_id' => $transaction->id,
        'planned_transaction_id' => $planned_transaction->id,
        'sum_to_balance' => true,
    ]);
});

test('it respects sum to balance false when given', function () {
    $family = createFamily();
    $account = createAccount($family);
    $transaction = createTransaction($account);
    $planned_transaction = createPlannedTransaction($family, '2026-08-01', '2026-08-31');

    app(VinculateTransactionsToPlannedTransactions::class)->attachTransactionToPlannedTransaction(
        $transaction,
        $planned_transaction,
        8,
        2026,
        false,
    );

    $this->assertDatabaseHas('transaction_sync_with_plannings', [
        'transaction_id' => $transaction->id,
        'planned_transaction_id' => $planned_transaction->id,
        'sum_to_balance' => false,
    ]);
});

test('it isolates the month before attaching when the planned transaction spans multiple months', function () {
    $family = createFamily();
    $account = createAccount($family);
    $transaction = createTransaction($account);
    $planned_transaction = createPlannedTransaction($family, '2026-06-01', '2026-09-30');

    app(VinculateTransactionsToPlannedTransactions::class)->attachTransactionToPlannedTransaction(
        $transaction,
        $planned_transaction,
        8,
        2026,
    );

    $linked_id = DB::table('transaction_sync_with_plannings')->where('transaction_id', $transaction->id)->value('planned_transaction_id');
    expect($linked_id)->not->toBeNull();

    $linked_planned_transaction = PlannedTransaction::find($linked_id);
    expect($linked_planned_transaction->start_date->equalTo(Carbon::create(2026, 8, 1)))->toBeTrue();
    expect($linked_planned_transaction->end_date->equalTo(Carbon::create(2026, 8, 31)))->toBeTrue();

    // Isolation should have produced 3 rows total for the signature: past, target, future.
    expect(PlannedTransaction::where('signature', $planned_transaction->signature)->get())->toHaveCount(3);
});

test('it detaches the transaction from the given planned transaction', function () {
    $family = createFamily();
    $account = createAccount($family);
    $transaction = createTransaction($account);
    $planned_transaction = createPlannedTransaction($family, '2026-08-01', '2026-08-31');

    app(VinculateTransactionsToPlannedTransactions::class)->attachTransactionToPlannedTransaction(
        $transaction,
        $planned_transaction,
        8,
        2026,
    );
    $this->assertDatabaseHas('transaction_sync_with_plannings', [
        'transaction_id' => $transaction->id,
        'planned_transaction_id' => $planned_transaction->id,
    ]);

    app(VinculateTransactionsToPlannedTransactions::class)->detachTransactionFromPlannedTransaction($transaction, $planned_transaction);

    $this->assertDatabaseMissing('transaction_sync_with_plannings', [
        'transaction_id' => $transaction->id,
        'planned_transaction_id' => $planned_transaction->id,
    ]);
});

test('it allows attaching more than one transaction of different types to the same planned transaction', function () {
    $family = createFamily();
    $account = createAccount($family);
    $expense = createTransaction($account);
    $refund = Transaction::create([
        'account_id' => $account->id,
        'description' => 'Refund',
        'type' => TransactionTypes::PIX_RECEIVED->value,
        'amount' => 50.0,
        'status' => TransactionStatuses::RECEIVED->value,
        'payment_date' => '2026-08-12',
    ]);
    $planned_transaction = createPlannedTransaction($family, '2026-08-01', '2026-08-31');

    app(VinculateTransactionsToPlannedTransactions::class)->attachTransactionToPlannedTransaction($expense, $planned_transaction, 8, 2026);
    app(VinculateTransactionsToPlannedTransactions::class)->attachTransactionToPlannedTransaction($refund, $planned_transaction, 8, 2026);

    expect($planned_transaction->fresh()->transactions)->toHaveCount(2);
});

test('it allows attaching the same transaction to more than one planned transaction', function () {
    $family = createFamily();
    $account = createAccount($family);
    $transaction = createTransaction($account);
    $first_planned_transaction = createPlannedTransaction($family, '2026-08-01', '2026-08-31');
    $second_planned_transaction = createPlannedTransaction($family, '2026-08-01', '2026-08-31');

    app(VinculateTransactionsToPlannedTransactions::class)->attachTransactionToPlannedTransaction($transaction, $first_planned_transaction, 8, 2026);
    app(VinculateTransactionsToPlannedTransactions::class)->attachTransactionToPlannedTransaction($transaction, $second_planned_transaction, 8, 2026);

    expect($transaction->fresh()->planned_transactions)->toHaveCount(2);
});

test('it updates the flag instead of duplicating when attaching the same pair twice', function () {
    $family = createFamily();
    $account = createAccount($family);
    $transaction = createTransaction($account);
    $planned_transaction = createPlannedTransaction($family, '2026-08-01', '2026-08-31');

    app(VinculateTransactionsToPlannedTransactions::class)->attachTransactionToPlannedTransaction($transaction, $planned_transaction, 8, 2026, true);
    app(VinculateTransactionsToPlannedTransactions::class)->attachTransactionToPlannedTransaction($transaction, $planned_transaction, 8, 2026, false);

    expect(DB::table('transaction_sync_with_plannings')->where([
        'transaction_id' => $transaction->id,
        'planned_transaction_id' => $planned_transaction->id,
    ])->get())->toHaveCount(1);
    $this->assertDatabaseHas('transaction_sync_with_plannings', [
        'transaction_id' => $transaction->id,
        'planned_transaction_id' => $planned_transaction->id,
        'sum_to_balance' => false,
    ]);
});
