<?php

namespace Tests\Feature\AdjustsPlannedTransactionValueWithTransactionsTest;

use App\Contracts\AdjustsPlannedTransactionValueWithTransactions;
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

function createTransaction(Account $account, TransactionTypes $type, float $amount, string $date): Transaction
{
    return Transaction::create([
        'account_id' => $account->id,
        'description' => 'Test Transaction',
        'type' => $type->value,
        'amount' => $amount,
        'status' => in_array($type, [TransactionTypes::BANK_TRANSFER_RECEIVED, TransactionTypes::PIX_RECEIVED])
            ? TransactionStatuses::RECEIVED->value
            : TransactionStatuses::PAID->value,
        'payment_date' => $date,
    ]);
}

function createPlannedTransaction(Family $family, FlowTypes $type, float $expected_amount, string $start_date): PlannedTransaction
{
    return PlannedTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Test Planned Transaction',
        'start_date' => $start_date,
        'end_date' => null,
        'expected_amount' => $expected_amount,
        'type' => $type->value,
    ]);
}

test('it links the transaction to the planned transaction for the month', function () {
    $family = createFamily();
    $account = createAccount($family);

    $planned_transaction = createPlannedTransaction($family, FlowTypes::OUTCOME, -800.0, '2026-08-01');
    $transaction = createTransaction($account, TransactionTypes::DEBIT_CARD_PAYMENT, -200.0, '2026-08-10');

    app(AdjustsPlannedTransactionValueWithTransactions::class)->adjustPlannedTransactionValueWithTransaction(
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

    $planned_transaction = createPlannedTransaction($family, FlowTypes::OUTCOME, -800.0, '2026-08-01');
    $transaction = createTransaction($account, TransactionTypes::DEBIT_CARD_PAYMENT, -200.0, '2026-08-10');

    app(AdjustsPlannedTransactionValueWithTransactions::class)->adjustPlannedTransactionValueWithTransaction(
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

test('it does not change the expected amount', function () {
    $family = createFamily();
    $account = createAccount($family);

    $planned_transaction = createPlannedTransaction($family, FlowTypes::OUTCOME, -800.0, '2026-08-01');
    $transaction = createTransaction($account, TransactionTypes::DEBIT_CARD_PAYMENT, -200.0, '2026-08-10');

    $result = app(AdjustsPlannedTransactionValueWithTransactions::class)->adjustPlannedTransactionValueWithTransaction(
        $transaction,
        $planned_transaction,
        8,
        2026,
    );

    expect($result->expected_amount)->toEqual(-800.0);
});

test('it splits the planned transaction so only the target month is linked', function () {
    $family = createFamily();
    $account = createAccount($family);

    $planned_transaction = createPlannedTransaction($family, FlowTypes::OUTCOME, -800.0, '2026-06-01');
    $transaction = createTransaction($account, TransactionTypes::DEBIT_CARD_PAYMENT, -200.0, '2026-08-10');

    app(AdjustsPlannedTransactionValueWithTransactions::class)->adjustPlannedTransactionValueWithTransaction(
        $transaction,
        $planned_transaction,
        8,
        2026,
    );

    $all_planned_transactions = PlannedTransaction::where('signature', $planned_transaction->signature)->orderBy('start_date')->get();

    expect($all_planned_transactions)->toHaveCount(3);
    expect($all_planned_transactions[0]->end_date->equalTo(Carbon::create(2026, 7, 31)))->toBeTrue();
    expect($all_planned_transactions[1]->start_date->equalTo(Carbon::create(2026, 8, 1)))->toBeTrue();
    expect($all_planned_transactions[1]->end_date->equalTo(Carbon::create(2026, 8, 31)))->toBeTrue();
    expect($all_planned_transactions[2]->start_date->equalTo(Carbon::create(2026, 9, 1)))->toBeTrue();

    // Every isolated row keeps the original expected_amount - linking never mutates it.
    expect($all_planned_transactions[0]->expected_amount)->toEqual(-800.0);
    expect($all_planned_transactions[1]->expected_amount)->toEqual(-800.0);
    expect($all_planned_transactions[2]->expected_amount)->toEqual(-800.0);

    // Only the isolated row for the target month is actually linked.
    $this->assertDatabaseHas('transaction_sync_with_plannings', [
        'transaction_id' => $transaction->id,
        'planned_transaction_id' => $all_planned_transactions[1]->id,
    ]);
    $this->assertDatabaseMissing('transaction_sync_with_plannings', [
        'transaction_id' => $transaction->id,
        'planned_transaction_id' => $all_planned_transactions[0]->id,
    ]);
    $this->assertDatabaseMissing('transaction_sync_with_plannings', [
        'transaction_id' => $transaction->id,
        'planned_transaction_id' => $all_planned_transactions[2]->id,
    ]);
});
