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

uses(RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $response = $this->get(route('home'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('home'));
    $response->assertOk();
});

test('authenticated users with no family still get an empty page', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    // A brand-new user has no family yet, so refreshCurrentFamily() can't select one - the
    // page must still render (no redirect), same as every other family-scoped page.
    $response = $this->get(route('home'));
    $response->assertOk();
});

test('the page renders every section for a family with data', function () {
    $user = User::factory()->create();
    $family = Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
    $user->families()->attach($family->id);

    $account = Account::create([
        'family_id' => $family->id,
        'bank' => Banks::cases()[0]->value,
        'name' => 'Nubank Corrente',
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);

    Transaction::create([
        'account_id' => $account->id,
        'description' => 'Big Paycheck',
        'type' => TransactionTypes::PIX_RECEIVED->value,
        'amount' => 5000.0,
        'status' => TransactionStatuses::RECEIVED->value,
        'payment_date' => '2026-08-03',
    ]);
    Transaction::create([
        'account_id' => $account->id,
        'description' => 'Big Purchase',
        'type' => TransactionTypes::PIX_SENT->value,
        'amount' => -700.0,
        'status' => TransactionStatuses::PAID->value,
        'payment_date' => '2026-08-10',
    ]);

    ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Rent',
        'start_date' => '2026-01-01',
        'end_date' => null,
        'expected_date' => '2026-01-05',
        'expected_amount' => -1800.0,
        'type' => TransactionTypes::CREDIT_CARD_PAYMENT->value,
    ]);

    PlannedTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Groceries Budget',
        'start_date' => '2026-01-01',
        'end_date' => null,
        'expected_amount' => -2000.0,
        'type' => FlowTypes::OUTCOME->value,
    ]);

    Carbon::setTestNow('2026-08-15');
    $this->actingAs($user);
    session(['current_family_id' => $family->id]);

    $response = $this->get(route('home'));

    $response->assertOk();
    $response->assertSee('Nubank Corrente');
    $response->assertSee('Rent');
    $response->assertSee('Groceries Budget');
    $response->assertSee('Big Paycheck');
    $response->assertSee('Big Purchase');
    $response->assertSee('Income and outcome by week');
    $response->assertSee('Outcome by account');
    $response->assertSee('Biggest outcomes');
    $response->assertSee('Biggest incomes');

    // Balance for the month: 5000 - 700 - 1800 (rent, no linked transaction) = 2500.
    $response->assertSee('R$ 2.500,00');
});

test('the page preserves scheduler and planning menus and modals', function () {
    $user = User::factory()->create();
    $family = Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
    $user->families()->attach($family->id);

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

    $planning = PlannedTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Groceries Budget',
        'start_date' => '2026-01-01',
        'end_date' => null,
        'expected_amount' => -2000.0,
        'type' => FlowTypes::OUTCOME->value,
    ]);

    Carbon::setTestNow('2026-08-15');
    $this->actingAs($user);
    session(['current_family_id' => $family->id]);

    $response = $this->get(route('home'));

    $response->assertOk();

    // Scheduler menu: Edit, Sync with scheduler, Adjust scheduler value.
    $response->assertSee('Sync with scheduler');
    $response->assertSee('Adjust scheduler value');
    $response->assertSee('select-transaction-to-sync-'.$scheduler->id, false);
    $response->assertSee('select-transactions-to-vinculate-'.$scheduler->id, false);

    // Planning menu: Edit, Sync with planning, Adjust planning value.
    $response->assertSee('Sync with planning');
    $response->assertSee('Adjust planning value');
    $response->assertSee('select-transactions-to-sync-planning-'.$planning->id, false);
    $response->assertSee('select-transactions-to-vinculate-planning-'.$planning->id, false);
});

test('the scheduler list shows the final expected value original value and current balance', function () {
    $user = User::factory()->create();
    $family = Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
    $user->families()->attach($family->id);

    $account = Account::create([
        'family_id' => $family->id,
        'bank' => Banks::cases()[0]->value,
        'name' => 'Test Account',
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);

    $scheduler = ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Loan Payback',
        'start_date' => '2026-08-01',
        'end_date' => '2026-08-31',
        'expected_date' => '2026-08-20',
        'expected_amount' => 400.0,
        'type' => TransactionTypes::PIX_RECEIVED->value,
    ]);

    foreach ([[TransactionTypes::PIX_RECEIVED, 100.0], [TransactionTypes::CREDIT_CARD_PAYMENT, -50.0]] as [$type, $amount]) {
        $transaction = Transaction::create([
            'account_id' => $account->id,
            'description' => 'Linked',
            'type' => $type->value,
            'amount' => $amount,
            'status' => TransactionStatuses::PAID->value,
            'payment_date' => '2026-08-10',
        ]);
        $scheduler->transactions()->attach($transaction->id, ['sum_to_balance' => true]);
    }

    Carbon::setTestNow('2026-08-15');
    $this->actingAs($user);
    session(['current_family_id' => $family->id]);

    $response = $this->get(route('home'));

    $response->assertOk();

    // Final value: 400 original + 50 raised by the opposite-direction transaction.
    $response->assertSee('R$ 450,00');
    $response->assertSee('Original expected value: R$ 400,00');
    $response->assertSee('Final expected value: R$ 450,00');

    // Balance: final value (450) minus what was received (100).
    $response->assertSee('Current balance: R$ 350,00');
});
