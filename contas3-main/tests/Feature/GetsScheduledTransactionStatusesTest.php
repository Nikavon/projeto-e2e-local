<?php

namespace Tests\Feature\GetsScheduledTransactionStatusesTest;

use App\Contracts\GetsScheduledTransactionStatuses;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Enums\ScheduledTransactionPaymentStatuses;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use App\Models\Account;
use App\Models\Family;
use App\Models\ScheduledTransaction;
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

function createScheduledTransaction(Family $family, float $expected_amount, TransactionTypes $type, string $expected_date = '2026-08-01'): ScheduledTransaction
{
    return ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Test Scheduler',
        'start_date' => '2026-08-01',
        'end_date' => null,
        'expected_date' => $expected_date,
        'expected_amount' => $expected_amount,
        'type' => $type->value,
    ]);
}

function attachPaidTransaction(Account $account, ScheduledTransaction $scheduled_transaction, TransactionTypes $type, float $amount): void
{
    $transaction = Transaction::create([
        'account_id' => $account->id,
        'description' => 'Test Transaction',
        'type' => $type->value,
        'amount' => $amount,
        'status' => TransactionStatuses::PAID->value,
        'payment_date' => '2026-08-10',
    ]);

    $scheduled_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => true]);
}

test('it is paid when the balance is zero', function () {
    $family = createFamily();
    $account = createAccount($family);
    $scheduled_transaction = createScheduledTransaction($family, -800.0, TransactionTypes::CREDIT_CARD_PAYMENT);
    attachPaidTransaction($account, $scheduled_transaction, TransactionTypes::CREDIT_CARD_PAYMENT, -800.0);

    $status = app(GetsScheduledTransactionStatuses::class)->getPaymentStatus(
        $scheduled_transaction->fresh(),
        8,
        2026,
        Carbon::create(2026, 8, 1),
    );

    expect($status)->toEqual(ScheduledTransactionPaymentStatuses::PAID);
});

test('negative type is paid when more was paid than expected', function () {
    $family = createFamily();
    $account = createAccount($family);
    $scheduled_transaction = createScheduledTransaction($family, -800.0, TransactionTypes::CREDIT_CARD_PAYMENT);
    attachPaidTransaction($account, $scheduled_transaction, TransactionTypes::CREDIT_CARD_PAYMENT, -900.0);

    $status = app(GetsScheduledTransactionStatuses::class)->getPaymentStatus(
        $scheduled_transaction->fresh(),
        8,
        2026,
        Carbon::create(2026, 8, 1),
    );

    expect($status)->toEqual(ScheduledTransactionPaymentStatuses::PAID);
});

test('it is overdue when unpaid and the expected date is before the target date', function () {
    $family = createFamily();
    $scheduled_transaction = createScheduledTransaction($family, -800.0, TransactionTypes::CREDIT_CARD_PAYMENT, '2026-08-05');

    $status = app(GetsScheduledTransactionStatuses::class)->getPaymentStatus(
        $scheduled_transaction,
        8,
        2026,
        Carbon::create(2026, 8, 20),
    );

    expect($status)->toEqual(ScheduledTransactionPaymentStatuses::OVERDUE);
});

test('it is pending when unpaid and the expected date is after the target date', function () {
    $family = createFamily();
    $scheduled_transaction = createScheduledTransaction($family, -800.0, TransactionTypes::CREDIT_CARD_PAYMENT, '2026-08-20');

    $status = app(GetsScheduledTransactionStatuses::class)->getPaymentStatus(
        $scheduled_transaction,
        8,
        2026,
        Carbon::create(2026, 8, 5),
    );

    expect($status)->toEqual(ScheduledTransactionPaymentStatuses::PENDING);
});

test('it adjusts the expected date to the requested month and year', function () {
    $family = createFamily();

    // Expected date originally in June, but we ask about the September occurrence.
    $scheduled_transaction = createScheduledTransaction($family, -800.0, TransactionTypes::CREDIT_CARD_PAYMENT, '2026-06-05');

    $status = app(GetsScheduledTransactionStatuses::class)->getPaymentStatus(
        $scheduled_transaction,
        9,
        2026,
        Carbon::create(2026, 9, 1),
    );

    expect($status)->toEqual(ScheduledTransactionPaymentStatuses::PENDING);
});

test('it clamps the expected day instead of overflowing into the next month', function () {
    $family = createFamily();

    // Expected date on the 31st, re-anchored to February (28 days in 2026): without
    // clamping, Carbon overflows Feb 31 into March 3rd, which would read as not yet due.
    $scheduled_transaction = createScheduledTransaction($family, -800.0, TransactionTypes::CREDIT_CARD_PAYMENT, '2026-01-31');

    $status = app(GetsScheduledTransactionStatuses::class)->getPaymentStatus(
        $scheduled_transaction,
        2,
        2026,
        Carbon::create(2026, 3, 1),
    );

    expect($status)->toEqual(ScheduledTransactionPaymentStatuses::OVERDUE);
});
