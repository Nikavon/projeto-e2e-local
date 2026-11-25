<?php

use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Enums\FlowTypes;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use App\Models\Account;
use App\Models\Family;
use App\Models\PlannedTransaction;
use App\Models\ScheduledTransaction;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('transactions and home pages render with sum to balance links', function () {
    $user = User::factory()->create();
    $family = Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
    $user->families()->attach($family->id);

    $account = Account::create([
        'family_id' => $family->id,
        'bank' => Banks::cases()[0]->value,
        'name' => 'Test Account',
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);

    $transaction = Transaction::create([
        'account_id' => $account->id,
        'description' => 'Test Transaction',
        'type' => TransactionTypes::DEBIT_CARD_PAYMENT->value,
        'amount' => -150.0,
        'status' => TransactionStatuses::PAID->value,
        'payment_date' => now()->format('Y-m-d'),
    ]);

    $scheduled_transaction = ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Test Scheduler',
        'start_date' => now()->startOfMonth()->format('Y-m-d'),
        'expected_date' => now()->format('Y-m-d'),
        'expected_amount' => -500.0,
        'type' => TransactionTypes::CREDIT_CARD_PAYMENT->value,
    ]);

    $planned_transaction = PlannedTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Test Planning',
        'start_date' => now()->startOfMonth()->format('Y-m-d'),
        'expected_amount' => -300.0,
        'type' => FlowTypes::OUTCOME->value,
    ]);

    // One sum_to_balance = true link and one = false link, so both branches of every
    // dialog's mount()/checkbox prefill (⚡sync-scheduler, ⚡sync-planning,
    // ⚡vinculate-scheduler-value, ⚡vinculate-planning-value on the transactions page, and
    // ⚡sync, ⚡sync-transactions-to-planning, ⚡vinculate-scheduler-value-list,
    // ⚡vinculate-planning-value-list on the home page) are exercised by these two pages.
    $scheduled_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => true]);
    $planned_transaction->transactions()->attach($transaction->id, ['sum_to_balance' => false]);

    $this->actingAs($user);
    session(['current_family_id' => $family->id]);

    $this->get(route('transactions'))->assertOk()
        ->assertSeeInOrder(['Test Transaction', 'Scheduler', 'Planning']);
    $this->get(route('home'))->assertOk()->assertSee('Test Scheduler')->assertSee('Test Planning');
});
