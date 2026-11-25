<?php

namespace Tests\Feature\GetsScheduledTransactionValuesTest;

use App\Contracts\GetsScheduledTransactionValues;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use App\Models\Account;
use App\Models\Family;
use App\Models\ScheduledTransaction;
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

function createScheduledTransaction(Family $family, float $expected_amount, TransactionTypes $type = TransactionTypes::CREDIT_CARD_PAYMENT): ScheduledTransaction
{
    return ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Test Scheduler',
        'start_date' => '2026-08-01',
        'end_date' => null,
        'expected_date' => '2026-08-01',
        'expected_amount' => $expected_amount,
        'type' => $type->value,
    ]);
}

function createTransaction(Account $account, ?ScheduledTransaction $scheduled_transaction, TransactionTypes $type, float $amount, bool $sum_to_balance = true): Transaction
{
    $transaction = Transaction::create([
        'account_id' => $account->id,
        'description' => 'Test Transaction',
        'type' => $type->value,
        'amount' => $amount,
        'status' => TransactionStatuses::PAID->value,
        'payment_date' => '2026-08-10',
    ]);

    if ($scheduled_transaction) {
        $scheduled_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => $sum_to_balance]);
    }

    return $transaction;
}

test('balance equals expected amount when there are no related transactions', function () {
    $family = createFamily();
    $scheduled_transaction = createScheduledTransaction($family, -800.0);

    $balance = app(GetsScheduledTransactionValues::class)->getScheduledTransactionBalance($scheduled_transaction);

    expect($balance)->toEqual(-800.0);
});

test('balance subtracts the sum of related transactions from the expected amount', function () {
    $family = createFamily();
    $account = createAccount($family);
    $scheduled_transaction = createScheduledTransaction($family, -800.0);

    createTransaction($account, $scheduled_transaction, TransactionTypes::DEBIT_CARD_PAYMENT, -300.0);
    createTransaction($account, $scheduled_transaction, TransactionTypes::DEBIT_CARD_PAYMENT, -200.0);

    $balance = app(GetsScheduledTransactionValues::class)->getScheduledTransactionBalance($scheduled_transaction->fresh());

    expect($balance)->toEqual(-300.0);
});

test('balance ignores transactions related to other scheduled transactions', function () {
    $family = createFamily();
    $account = createAccount($family);
    $scheduled_transaction = createScheduledTransaction($family, -800.0);
    $other_scheduled_transaction = createScheduledTransaction($family, -500.0);

    createTransaction($account, $other_scheduled_transaction, TransactionTypes::DEBIT_CARD_PAYMENT, -500.0);

    $balance = app(GetsScheduledTransactionValues::class)->getScheduledTransactionBalance($scheduled_transaction->fresh());

    expect($balance)->toEqual(-800.0);
});

test('balance ignores transactions linked with sum to balance false', function () {
    $family = createFamily();
    $account = createAccount($family);
    $scheduled_transaction = createScheduledTransaction($family, -800.0);

    createTransaction($account, $scheduled_transaction, TransactionTypes::DEBIT_CARD_PAYMENT, -300.0, sum_to_balance: false);

    $balance = app(GetsScheduledTransactionValues::class)->getScheduledTransactionBalance($scheduled_transaction->fresh());

    expect($balance)->toEqual(-800.0);
});

test('final value equals expected amount when there are no related transactions', function () {
    $family = createFamily();
    $scheduled_transaction = createScheduledTransaction($family, 100.0, TransactionTypes::PIX_RECEIVED);

    $final_value = app(GetsScheduledTransactionValues::class)->getScheduledTransactionFinalValue($scheduled_transaction);

    expect($final_value)->toEqual(100.0);
});

test('final value stays at expected amount for a same direction partial payment', function () {
    $family = createFamily();
    $account = createAccount($family);
    $scheduled_transaction = createScheduledTransaction($family, 100.0, TransactionTypes::PIX_RECEIVED);

    createTransaction($account, $scheduled_transaction, TransactionTypes::PIX_RECEIVED, 10.0);

    $final_value = app(GetsScheduledTransactionValues::class)->getScheduledTransactionFinalValue($scheduled_transaction->fresh());

    expect($final_value)->toEqual(100.0);
});

test('final value grows with an overshooting same direction payment', function () {
    $family = createFamily();
    $account = createAccount($family);
    $scheduled_transaction = createScheduledTransaction($family, 100.0, TransactionTypes::PIX_RECEIVED);

    createTransaction($account, $scheduled_transaction, TransactionTypes::PIX_RECEIVED, 150.0);

    $final_value = app(GetsScheduledTransactionValues::class)->getScheduledTransactionFinalValue($scheduled_transaction->fresh());

    expect($final_value)->toEqual(150.0);
});

test('final value raises when an opposite direction transaction is synced', function () {
    $family = createFamily();
    $account = createAccount($family);
    $scheduled_transaction = createScheduledTransaction($family, 100.0, TransactionTypes::PIX_RECEIVED);

    createTransaction($account, $scheduled_transaction, TransactionTypes::PIX_SENT, -10.0);

    $final_value = app(GetsScheduledTransactionValues::class)->getScheduledTransactionFinalValue($scheduled_transaction->fresh());

    expect($final_value)->toEqual(110.0);
});

test('final value for an expense scheduler mirrors the income case', function () {
    $family = createFamily();
    $account = createAccount($family);
    $scheduled_transaction = createScheduledTransaction($family, -100.0, TransactionTypes::CREDIT_CARD_PAYMENT);

    createTransaction($account, $scheduled_transaction, TransactionTypes::PIX_RECEIVED, 10.0);

    $final_value = app(GetsScheduledTransactionValues::class)->getScheduledTransactionFinalValue($scheduled_transaction->fresh());

    expect($final_value)->toEqual(-110.0);
});

test('final value ignores transactions linked with sum to balance false', function () {
    $family = createFamily();
    $account = createAccount($family);
    $scheduled_transaction = createScheduledTransaction($family, 100.0, TransactionTypes::PIX_RECEIVED);

    createTransaction($account, $scheduled_transaction, TransactionTypes::PIX_SENT, -10.0, sum_to_balance: false);

    $final_value = app(GetsScheduledTransactionValues::class)->getScheduledTransactionFinalValue($scheduled_transaction->fresh());

    expect($final_value)->toEqual(100.0);
});

test('opposite direction transaction still leaves the balance pending', function () {
    $family = createFamily();
    $account = createAccount($family);
    $scheduled_transaction = createScheduledTransaction($family, 100.0, TransactionTypes::PIX_RECEIVED);

    createTransaction($account, $scheduled_transaction, TransactionTypes::PIX_SENT, -10.0);

    // The final value moved from 100 to 110, and the balance (what's still outstanding)
    // moves with it, since it's computed as expected_amount - paid_amount = 100 - (-10).
    $balance = app(GetsScheduledTransactionValues::class)->getScheduledTransactionBalance($scheduled_transaction->fresh());

    expect($balance)->toEqual(110.0);
});

test('actual value is zero when there are no related transactions', function () {
    $family = createFamily();
    $scheduled_transaction = createScheduledTransaction($family, -800.0);

    $actual_value = app(GetsScheduledTransactionValues::class)->getScheduledTransactionActualValue($scheduled_transaction);

    expect($actual_value)->toEqual(0.0);
});

test('actual value is the unclamped linked transaction sum not the final value', function () {
    $family = createFamily();
    $account = createAccount($family);
    $scheduled_transaction = createScheduledTransaction($family, -1000.0);

    createTransaction($account, $scheduled_transaction, TransactionTypes::DEBIT_CARD_PAYMENT, -300.0);

    $actual_value = app(GetsScheduledTransactionValues::class)->getScheduledTransactionActualValue($scheduled_transaction->fresh());
    $final_value = app(GetsScheduledTransactionValues::class)->getScheduledTransactionFinalValue($scheduled_transaction->fresh());

    expect($actual_value)->toEqual(-300.0);
    expect($final_value)->toEqual(-1000.0);
});

test('actual value ignores transactions linked with sum to balance false', function () {
    $family = createFamily();
    $account = createAccount($family);
    $scheduled_transaction = createScheduledTransaction($family, -1000.0);

    createTransaction($account, $scheduled_transaction, TransactionTypes::DEBIT_CARD_PAYMENT, -300.0, sum_to_balance: false);

    $actual_value = app(GetsScheduledTransactionValues::class)->getScheduledTransactionActualValue($scheduled_transaction->fresh());

    expect($actual_value)->toEqual(0.0);
});

test('actual date is null when nothing is linked', function () {
    $family = createFamily();
    $scheduled_transaction = createScheduledTransaction($family, -1000.0);

    $actual_date = app(GetsScheduledTransactionValues::class)->getScheduledTransactionActualDate($scheduled_transaction);

    expect($actual_date)->toBeNull();
});

test('actual date is the latest linked transactions date', function () {
    $family = createFamily();
    $account = createAccount($family);
    $scheduled_transaction = createScheduledTransaction($family, -1000.0);

    createTransaction($account, $scheduled_transaction, TransactionTypes::DEBIT_CARD_PAYMENT, -300.0);
    $later = Transaction::create([
        'account_id' => $account->id,
        'description' => 'Later payment',
        'type' => TransactionTypes::DEBIT_CARD_PAYMENT->value,
        'amount' => -700.0,
        'status' => TransactionStatuses::PAID->value,
        'payment_date' => '2026-08-20',
    ]);
    $scheduled_transaction->transactions()->attach($later->id, ['sum_to_balance' => true]);

    $actual_date = app(GetsScheduledTransactionValues::class)->getScheduledTransactionActualDate($scheduled_transaction->fresh());

    expect($actual_date->isSameDay($later->payment_date))->toBeTrue();
});

test('actual date ignores transactions linked with sum to balance false', function () {
    $family = createFamily();
    $account = createAccount($family);
    $scheduled_transaction = createScheduledTransaction($family, -1000.0);

    createTransaction($account, $scheduled_transaction, TransactionTypes::DEBIT_CARD_PAYMENT, -300.0, sum_to_balance: false);

    $actual_date = app(GetsScheduledTransactionValues::class)->getScheduledTransactionActualDate($scheduled_transaction->fresh());

    expect($actual_date)->toBeNull();
});
