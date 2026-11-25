<?php

namespace Tests\Feature\GetsPlannedTransactionValuesTest;

use App\Contracts\GetsPlannedTransactionValues;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Enums\FlowTypes;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use App\Models\Account;
use App\Models\Family;
use App\Models\PlannedTransaction;
use App\Models\Transaction;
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

function createPlannedTransaction(Family $family, float $expected_amount, FlowTypes $type = FlowTypes::OUTCOME): PlannedTransaction
{
    return PlannedTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Test Planned Transaction',
        'start_date' => '2026-08-01',
        'end_date' => null,
        'expected_amount' => $expected_amount,
        'type' => $type->value,
    ]);
}

function createTransaction(Account $account, ?PlannedTransaction $planned_transaction, TransactionTypes $type, float $amount, bool $sum_to_balance = true): Transaction
{
    $transaction = Transaction::create([
        'account_id' => $account->id,
        'description' => 'Test Transaction',
        'type' => $type->value,
        'amount' => $amount,
        'status' => TransactionStatuses::PAID->value,
        'payment_date' => '2026-08-10',
    ]);

    if ($planned_transaction) {
        $planned_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => $sum_to_balance]);
    }

    return $transaction;
}

test('balance equals expected amount when there are no related transactions', function () {
    $family = createFamily();
    $planned_transaction = createPlannedTransaction($family, -800.0);

    $balance = app(GetsPlannedTransactionValues::class)->getPlannedTransactionBalance($planned_transaction);

    expect($balance)->toEqual(-800.0);
});

test('balance subtracts the sum of related transactions from the expected amount', function () {
    $family = createFamily();
    $account = createAccount($family);
    $planned_transaction = createPlannedTransaction($family, -800.0);

    createTransaction($account, $planned_transaction, TransactionTypes::DEBIT_CARD_PAYMENT, -300.0);
    createTransaction($account, $planned_transaction, TransactionTypes::DEBIT_CARD_PAYMENT, -200.0);

    $balance = app(GetsPlannedTransactionValues::class)->getPlannedTransactionBalance($planned_transaction->fresh());

    expect($balance)->toEqual(-300.0);
});

test('balance ignores transactions related to other planned transactions', function () {
    $family = createFamily();
    $account = createAccount($family);
    $planned_transaction = createPlannedTransaction($family, -800.0);
    $other_planned_transaction = createPlannedTransaction($family, -500.0);

    createTransaction($account, $other_planned_transaction, TransactionTypes::DEBIT_CARD_PAYMENT, -500.0);

    $balance = app(GetsPlannedTransactionValues::class)->getPlannedTransactionBalance($planned_transaction->fresh());

    expect($balance)->toEqual(-800.0);
});

test('balance ignores transactions linked with sum to balance false', function () {
    $family = createFamily();
    $account = createAccount($family);
    $planned_transaction = createPlannedTransaction($family, -800.0);

    createTransaction($account, $planned_transaction, TransactionTypes::DEBIT_CARD_PAYMENT, -300.0, sum_to_balance: false);

    $balance = app(GetsPlannedTransactionValues::class)->getPlannedTransactionBalance($planned_transaction->fresh());

    expect($balance)->toEqual(-800.0);
});

test('final value equals expected amount when there are no related transactions', function () {
    $family = createFamily();
    $planned_transaction = createPlannedTransaction($family, -800.0);

    $final_value = app(GetsPlannedTransactionValues::class)->getPlannedTransactionFinalValue($planned_transaction);

    expect($final_value)->toEqual(-800.0);
});

test('final value stays at expected amount for a same direction partial fulfillment', function () {
    $family = createFamily();
    $account = createAccount($family);
    $planned_transaction = createPlannedTransaction($family, -800.0);

    createTransaction($account, $planned_transaction, TransactionTypes::DEBIT_CARD_PAYMENT, -300.0);

    $final_value = app(GetsPlannedTransactionValues::class)->getPlannedTransactionFinalValue($planned_transaction->fresh());

    expect($final_value)->toEqual(-800.0);
});

test('final value raises when an opposite direction transaction is synced', function () {
    $family = createFamily();
    $account = createAccount($family);
    $planned_transaction = createPlannedTransaction($family, -800.0);

    createTransaction($account, $planned_transaction, TransactionTypes::PIX_RECEIVED, 50.0);

    $final_value = app(GetsPlannedTransactionValues::class)->getPlannedTransactionFinalValue($planned_transaction->fresh());

    expect($final_value)->toEqual(-850.0);
});

test('final value for an income planning mirrors the outcome case', function () {
    $family = createFamily();
    $account = createAccount($family);
    $planned_transaction = createPlannedTransaction($family, 800.0, FlowTypes::INCOME);

    createTransaction($account, $planned_transaction, TransactionTypes::DEBIT_CARD_PAYMENT, -50.0);

    $final_value = app(GetsPlannedTransactionValues::class)->getPlannedTransactionFinalValue($planned_transaction->fresh());

    expect($final_value)->toEqual(850.0);
});

test('final value ignores transactions linked with sum to balance false', function () {
    $family = createFamily();
    $account = createAccount($family);
    $planned_transaction = createPlannedTransaction($family, -800.0);

    createTransaction($account, $planned_transaction, TransactionTypes::PIX_RECEIVED, 50.0, sum_to_balance: false);

    $final_value = app(GetsPlannedTransactionValues::class)->getPlannedTransactionFinalValue($planned_transaction->fresh());

    expect($final_value)->toEqual(-800.0);
});

test('actual value is zero when there are no related transactions', function () {
    $family = createFamily();
    $planned_transaction = createPlannedTransaction($family, -800.0);

    $actual_value = app(GetsPlannedTransactionValues::class)->getPlannedTransactionActualValue($planned_transaction);

    expect($actual_value)->toEqual(0.0);
});

test('actual value is the unclamped linked transaction sum not the final value', function () {
    $family = createFamily();
    $account = createAccount($family);
    $planned_transaction = createPlannedTransaction($family, -1000.0);

    createTransaction($account, $planned_transaction, TransactionTypes::DEBIT_CARD_PAYMENT, -300.0);

    $actual_value = app(GetsPlannedTransactionValues::class)->getPlannedTransactionActualValue($planned_transaction->fresh());
    $final_value = app(GetsPlannedTransactionValues::class)->getPlannedTransactionFinalValue($planned_transaction->fresh());

    expect($actual_value)->toEqual(-300.0);
    expect($final_value)->toEqual(-1000.0);
});

test('actual value ignores transactions linked with sum to balance false', function () {
    $family = createFamily();
    $account = createAccount($family);
    $planned_transaction = createPlannedTransaction($family, -1000.0);

    createTransaction($account, $planned_transaction, TransactionTypes::DEBIT_CARD_PAYMENT, -300.0, sum_to_balance: false);

    $actual_value = app(GetsPlannedTransactionValues::class)->getPlannedTransactionActualValue($planned_transaction->fresh());

    expect($actual_value)->toEqual(0.0);
});
