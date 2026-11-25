<?php

namespace Tests\Feature\GetsTransactionsTest;

use App\Contracts\GetsTransactions;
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

function createAccount(Family $family, AccountTypes $type): Account
{
    return Account::create([
        'family_id' => $family->id,
        'bank' => Banks::cases()[0]->value,
        'name' => 'Test Account',
        'type' => $type->value,
    ]);
}

function createTransaction(Account $account, TransactionTypes $type, float $amount, string $payment_date, ?string $debit_date = null): Transaction
{
    return Transaction::create([
        'account_id' => $account->id,
        'description' => 'Test Transaction',
        'amount' => $amount,
        'payment_date' => $payment_date,
        'debit_date' => $debit_date,
        'type' => $type->value,
        'status' => TransactionStatuses::PAID->value,
    ]);
}

test('it filters currency account transactions by payment date', function () {
    $family = createFamily();
    $account = createAccount($family, AccountTypes::CURRENCY_ACCOUNT);

    $inMonth = createTransaction($account, TransactionTypes::PIX_SENT, -100.0, '2026-08-15');
    createTransaction($account, TransactionTypes::PIX_SENT, -200.0, '2026-09-15');

    $transactions = app(GetsTransactions::class)->getTransactionsByMonthByFamily($family, 8, 2026);

    expect($transactions)->toHaveCount(1);
    expect($transactions->first()->id)->toEqual($inMonth->id);
});

test('it filters credit card account transactions by debit date instead of payment date', function () {
    $family = createFamily();
    $account = createAccount($family, AccountTypes::CREDIT_CARD);

    $inMonth = createTransaction($account, TransactionTypes::CREDIT_CARD_PAYMENT, -100.0, '2026-07-20', '2026-08-10');
    createTransaction($account, TransactionTypes::CREDIT_CARD_PAYMENT, -200.0, '2026-08-20', '2026-09-10');

    $transactions = app(GetsTransactions::class)->getTransactionsByMonthByFamily($family, 8, 2026);

    expect($transactions)->toHaveCount(1);
    expect($transactions->first()->id)->toEqual($inMonth->id);
});

test('entries only returns positive transaction types', function () {
    $family = createFamily();
    $account = createAccount($family, AccountTypes::CURRENCY_ACCOUNT);

    $entry = createTransaction($account, TransactionTypes::PIX_RECEIVED, 100.0, '2026-08-01');
    createTransaction($account, TransactionTypes::PIX_SENT, -100.0, '2026-08-02');

    $transactions = app(GetsTransactions::class)->getEntriesTransactionsByMonthByFamily($family, 8, 2026);

    expect($transactions)->toHaveCount(1);
    expect($transactions->first()->id)->toEqual($entry->id);
});

test('exits only returns negative transaction types', function () {
    $family = createFamily();
    $account = createAccount($family, AccountTypes::CURRENCY_ACCOUNT);

    createTransaction($account, TransactionTypes::PIX_RECEIVED, 100.0, '2026-08-01');
    $exit = createTransaction($account, TransactionTypes::PIX_SENT, -100.0, '2026-08-02');

    $transactions = app(GetsTransactions::class)->getExitsTransactionsByMonthByFamily($family, 8, 2026);

    expect($transactions)->toHaveCount(1);
    expect($transactions->first()->id)->toEqual($exit->id);
});

test('it returns transactions related to a scheduled transaction signature', function () {
    $family = createFamily();
    $account = createAccount($family, AccountTypes::CURRENCY_ACCOUNT);
    $signature = (string) Str::uuid();

    $scheduled_transaction = ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => $signature,
        'description' => 'Test Scheduler',
        'start_date' => '2026-08-01',
        'end_date' => null,
        'expected_date' => '2026-08-01',
        'expected_amount' => -100.0,
        'type' => TransactionTypes::PIX_SENT->value,
    ]);

    $transaction = createTransaction($account, TransactionTypes::PIX_SENT, -100.0, '2026-08-10');
    $scheduled_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => true]);

    $transactions = app(GetsTransactions::class)->getTransactionsByScheduledTransactionSignature($signature, 8, 2026);

    expect($transactions)->toHaveCount(1);
    expect($transactions->first()->id)->toEqual($transaction->id);
});

test('it throws an exception when no scheduled transaction matches', function () {
    $this->expectException(\Exception::class);

    app(GetsTransactions::class)->getTransactionsByScheduledTransactionSignature((string) Str::uuid(), 8, 2026);
});

test('it gets a whole year grouped by month', function () {
    $family = createFamily();
    $account = createAccount($family, AccountTypes::CURRENCY_ACCOUNT);

    $january = createTransaction($account, TransactionTypes::PIX_SENT, -100.0, '2026-01-15');
    $august = createTransaction($account, TransactionTypes::PIX_SENT, -200.0, '2026-08-15');

    $by_month = app(GetsTransactions::class)->getTransactionsByYearByFamily($family, 2026);

    expect($by_month)->toHaveCount(12);
    expect($by_month->get(1)->first()->id)->toEqual($january->id);
    expect($by_month->get(8)->first()->id)->toEqual($august->id);
    expect($by_month->get(2))->toHaveCount(0);
});

test('the year fetch buckets credit cards by debit date not payment date', function () {
    $family = createFamily();
    $currency_account = createAccount($family, AccountTypes::CURRENCY_ACCOUNT);
    $credit_card = createAccount($family, AccountTypes::CREDIT_CARD);

    // Same dates, different account types: the currency-account transaction belongs to
    // December (payment_date), the credit-card transaction belongs to next January (debit_date).
    $currency_transaction = createTransaction($currency_account, TransactionTypes::DEBIT_CARD_PAYMENT, -100.0, '2026-12-28');
    $credit_card_transaction = createTransaction($credit_card, TransactionTypes::CREDIT_CARD_PAYMENT, -50.0, '2026-12-28', '2027-01-10');

    $by_month_2026 = app(GetsTransactions::class)->getTransactionsByYearByFamily($family, 2026);
    $by_month_2027 = app(GetsTransactions::class)->getTransactionsByYearByFamily($family, 2027);

    expect($by_month_2026->get(12)->first()->id)->toEqual($currency_transaction->id);
    expect($by_month_2026->get(12)->filter(fn (Transaction $t) => $t->id === $credit_card_transaction->id))->toHaveCount(0);
    expect($by_month_2027->get(1)->first()->id)->toEqual($credit_card_transaction->id);
});

test('biggest exits are ordered by magnitude and limited', function () {
    $family = createFamily();
    $account = createAccount($family, AccountTypes::CURRENCY_ACCOUNT);

    createTransaction($account, TransactionTypes::PIX_SENT, -50.0, '2026-03-01');
    $biggest = createTransaction($account, TransactionTypes::PIX_SENT, -900.0, '2026-05-01');
    $second_biggest = createTransaction($account, TransactionTypes::PIX_SENT, -400.0, '2026-07-01');
    createTransaction($account, TransactionTypes::PIX_RECEIVED, 1000.0, '2026-06-01');

    $biggest_exits = app(GetsTransactions::class)->getBiggestExitsTransactionsByYearByFamily($family, 2026, limit: 2);

    expect($biggest_exits)->toHaveCount(2);
    expect($biggest_exits->first()->id)->toEqual($biggest->id);
    expect($biggest_exits->get(1)->id)->toEqual($second_biggest->id);
});

test('biggest entries are ordered by magnitude descending', function () {
    $family = createFamily();
    $account = createAccount($family, AccountTypes::CURRENCY_ACCOUNT);

    createTransaction($account, TransactionTypes::PIX_RECEIVED, 50.0, '2026-03-01');
    $biggest = createTransaction($account, TransactionTypes::PIX_RECEIVED, 900.0, '2026-05-01');

    $biggest_entries = app(GetsTransactions::class)->getBiggestEntriesTransactionsByYearByFamily($family, 2026, limit: 5);

    expect($biggest_entries->first()->id)->toEqual($biggest->id);
});

test('biggest transactions honor the until month truncation', function () {
    $family = createFamily();
    $account = createAccount($family, AccountTypes::CURRENCY_ACCOUNT);

    $early = createTransaction($account, TransactionTypes::PIX_SENT, -100.0, '2026-02-01');
    createTransaction($account, TransactionTypes::PIX_SENT, -900.0, '2026-09-01');

    $biggest_exits = app(GetsTransactions::class)->getBiggestExitsTransactionsByYearByFamily($family, 2026, limit: 5, until_month: 3);

    expect($biggest_exits)->toHaveCount(1);
    expect($biggest_exits->first()->id)->toEqual($early->id);
});

test('biggest exits by month are sorted most negative first and respect the limit', function () {
    $family = createFamily();
    $account = createAccount($family, AccountTypes::CURRENCY_ACCOUNT);

    $biggest = createTransaction($account, TransactionTypes::PIX_SENT, -900.0, '2026-08-01');
    createTransaction($account, TransactionTypes::PIX_SENT, -100.0, '2026-08-02');
    createTransaction($account, TransactionTypes::PIX_SENT, -50.0, '2026-08-03');

    // Outside the month, must never appear.
    createTransaction($account, TransactionTypes::PIX_SENT, -5000.0, '2026-09-01');

    $biggest_exits = app(GetsTransactions::class)->getBiggestExitsTransactionsByMonthByFamily($family, 8, 2026, limit: 2);

    expect($biggest_exits)->toHaveCount(2);
    expect($biggest_exits->first()->id)->toEqual($biggest->id);
});

test('biggest entries by month are sorted most positive first and respect the limit', function () {
    $family = createFamily();
    $account = createAccount($family, AccountTypes::CURRENCY_ACCOUNT);

    $biggest = createTransaction($account, TransactionTypes::PIX_RECEIVED, 900.0, '2026-08-01');
    createTransaction($account, TransactionTypes::PIX_RECEIVED, 100.0, '2026-08-02');
    createTransaction($account, TransactionTypes::PIX_RECEIVED, 50.0, '2026-08-03');

    // Outside the month, must never appear.
    createTransaction($account, TransactionTypes::PIX_RECEIVED, 5000.0, '2026-09-01');

    $biggest_entries = app(GetsTransactions::class)->getBiggestEntriesTransactionsByMonthByFamily($family, 8, 2026, limit: 2);

    expect($biggest_entries)->toHaveCount(2);
    expect($biggest_entries->first()->id)->toEqual($biggest->id);
});

test('biggest by month buckets credit card transactions by debit date', function () {
    $family = createFamily();
    $account = createAccount($family, AccountTypes::CREDIT_CARD);

    $inMonth = createTransaction($account, TransactionTypes::CREDIT_CARD_PAYMENT, -300.0, '2026-07-28', '2026-08-05');
    createTransaction($account, TransactionTypes::CREDIT_CARD_PAYMENT, -400.0, '2026-08-28', '2026-09-05');

    $biggest_exits = app(GetsTransactions::class)->getBiggestExitsTransactionsByMonthByFamily($family, 8, 2026);

    expect($biggest_exits)->toHaveCount(1);
    expect($biggest_exits->first()->id)->toEqual($inMonth->id);
});
