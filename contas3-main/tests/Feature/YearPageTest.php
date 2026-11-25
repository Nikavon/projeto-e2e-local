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
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $response = $this->get(route('year'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the year page', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('year'));
    $response->assertOk();
});

test('authenticated users with no family still get an empty page', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    // A brand-new user has no family yet, so refreshCurrentFamily() can't select one - the
    // page must still render (no redirect), same as every other family-scoped page.
    $response = $this->get(route('year'));
    $response->assertOk();
});

test('increment year advances the current time by a year', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Carbon::setTestNow('2026-05-15');

    Livewire::test('pages::year')
        ->call('incrementYear')
        ->assertDispatched('refresh-current-time', current_time_as_string: '2027-05-15');
});

test('decrement year moves the current time back a year', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Carbon::setTestNow('2026-05-15');

    Livewire::test('pages::year')
        ->call('decrementYear')
        ->assertDispatched('refresh-current-time', current_time_as_string: '2025-05-15');
});

test('the page renders summary figures for a family with transactions', function () {
    $user = User::factory()->create();
    $family = Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
    $user->families()->attach($family->id);

    $account = Account::create([
        'family_id' => $family->id,
        'bank' => Banks::cases()[0]->value,
        'name' => 'Test Account',
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);

    Transaction::create([
        'account_id' => $account->id,
        'description' => 'Salary',
        'type' => TransactionTypes::PIX_RECEIVED->value,
        'amount' => 1000.0,
        'status' => TransactionStatuses::RECEIVED->value,
        'payment_date' => '2026-01-10',
    ]);
    Transaction::create([
        'account_id' => $account->id,
        'description' => 'Groceries',
        'type' => TransactionTypes::PIX_SENT->value,
        'amount' => -400.0,
        'status' => TransactionStatuses::PAID->value,
        'payment_date' => '2026-02-05',
    ]);

    Carbon::setTestNow('2026-12-15');
    $this->actingAs($user);
    session(['current_family_id' => $family->id]);

    $response = $this->get(route('year'));

    $response->assertOk();
    $response->assertSee('2026');

    // Net for the year: 1000 - 400 = 600.
    $response->assertSee('R$ 600,00');
});

test('the page renders the account matrix scheduler strip and planning cards', function () {
    $user = User::factory()->create();
    $family = Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
    $user->families()->attach($family->id);

    $account = Account::create([
        'family_id' => $family->id,
        'bank' => Banks::cases()[0]->value,
        'name' => 'Nubank Corrente',
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);

    $expense = Transaction::create([
        'account_id' => $account->id,
        'description' => 'Big Purchase',
        'type' => TransactionTypes::PIX_SENT->value,
        'amount' => -700.0,
        'status' => TransactionStatuses::PAID->value,
        'payment_date' => '2026-03-10',
    ]);
    Transaction::create([
        'account_id' => $account->id,
        'description' => 'Big Paycheck',
        'type' => TransactionTypes::PIX_RECEIVED->value,
        'amount' => 5000.0,
        'status' => TransactionStatuses::RECEIVED->value,
        'payment_date' => '2026-03-01',
    ]);

    $scheduler = ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Rent',
        'start_date' => '2026-01-01',
        'end_date' => null,
        'expected_date' => '2026-01-05',
        'expected_amount' => -1800.0,
        'type' => TransactionTypes::CREDIT_CARD_PAYMENT->value,
    ]);
    $scheduler->transactions()->attach($expense->id, ['sum_to_balance' => true]);

    $planning = PlannedTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Groceries Budget',
        'start_date' => '2026-01-01',
        'end_date' => null,
        'expected_amount' => -2000.0,
        'type' => FlowTypes::OUTCOME->value,
    ]);

    Carbon::setTestNow('2026-12-15');
    $this->actingAs($user);
    session(['current_family_id' => $family->id]);

    $response = $this->get(route('year'));

    $response->assertOk();
    $response->assertSee('Nubank Corrente');
    $response->assertSee('Rent');
    $response->assertSee('Groceries Budget');
    $response->assertSee('Big Purchase');
    $response->assertSee('Big Paycheck');
});
