<?php

namespace Tests\Feature\TransactionsFilterTest;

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

test('all filters start enabled and show every transaction', function () {
    [$user, $family, $debit_account, $credit_account] = createFamilyWithAccounts();
    createTransaction($debit_account, 'Debit Paid', TransactionStatuses::PAID);
    createTransaction($credit_account, 'Credit Received', TransactionStatuses::RECEIVED);

    Carbon::setTestNow('2026-08-15');
    $this->actingAs($user);
    session(['current_family_id' => $family->id]);

    Livewire::test('pages::transactions')
        ->assertSee('Debit Paid')
        ->assertSee('Credit Received');
});

test('switching off an account type hides transactions of that type', function () {
    [$user, $family, $debit_account, $credit_account] = createFamilyWithAccounts();
    createTransaction($debit_account, 'Debit Paid', TransactionStatuses::PAID);
    createTransaction($credit_account, 'Credit Received', TransactionStatuses::RECEIVED);

    Carbon::setTestNow('2026-08-15');
    $this->actingAs($user);
    session(['current_family_id' => $family->id]);

    // Switching a filter off is what each flux:switch in the Options menu does on click.
    Livewire::test('pages::transactions')
        ->call('toggleFilterOption', 'account_type_filter', AccountTypes::CREDIT_CARD->value)
        ->assertSee('Debit Paid')
        ->assertDontSee('Credit Received');
});

test('toggle filter option flips a value on and off', function () {
    [$user, $family] = createFamilyWithAccounts();

    $this->actingAs($user);
    session(['current_family_id' => $family->id]);

    $component = Livewire::test('pages::transactions');

    $component->assertSet('status_filter', fn (array $filter) => in_array(TransactionStatuses::PAID->value, $filter));

    $component->call('toggleFilterOption', 'status_filter', TransactionStatuses::PAID->value)
        ->assertSet('status_filter', fn (array $filter) => ! in_array(TransactionStatuses::PAID->value, $filter));

    $component->call('toggleFilterOption', 'status_filter', TransactionStatuses::PAID->value)
        ->assertSet('status_filter', fn (array $filter) => in_array(TransactionStatuses::PAID->value, $filter));
});

test('switching off a status hides transactions with that status', function () {
    [$user, $family, $debit_account] = createFamilyWithAccounts();
    createTransaction($debit_account, 'Debit Paid', TransactionStatuses::PAID);
    createTransaction($debit_account, 'Debit Pending', TransactionStatuses::PENDING);

    Carbon::setTestNow('2026-08-15');
    $this->actingAs($user);
    session(['current_family_id' => $family->id]);

    Livewire::test('pages::transactions')
        ->call('toggleFilterOption', 'status_filter', TransactionStatuses::PENDING->value)
        ->assertSee('Debit Paid')
        ->assertDontSee('Debit Pending');
});

test('switching off a tag hides only transactions carrying that tag and never untagged ones', function () {
    [$user, $family, $debit_account] = createFamilyWithAccounts();
    $untagged = createTransaction($debit_account, 'Untagged Transaction', TransactionStatuses::PAID);
    $scheduled = createTransaction($debit_account, 'Scheduled Transaction', TransactionStatuses::PAID);
    $planned = createTransaction($debit_account, 'Planned Transaction', TransactionStatuses::PAID);

    $scheduled_transaction = ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Rent',
        'start_date' => '2026-01-01',
        'expected_date' => '2026-08-05',
        'expected_amount' => -100.0,
        'type' => TransactionTypes::DEBIT_CARD_PAYMENT->value,
    ]);
    $scheduled_transaction->transactions()->attach($scheduled->id, ['sum_to_balance' => true]);

    $planned_transaction = PlannedTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Groceries',
        'start_date' => '2026-01-01',
        'expected_amount' => -100.0,
        'type' => FlowTypes::OUTCOME->value,
    ]);
    $planned_transaction->transactions()->attach($planned->id, ['sum_to_balance' => true]);

    Carbon::setTestNow('2026-08-15');
    $this->actingAs($user);
    session(['current_family_id' => $family->id]);

    Livewire::test('pages::transactions')
        ->call('toggleFilterOption', 'tag_filter', 'scheduler')
        ->assertSee('Untagged Transaction')
        ->assertSee('Planned Transaction')
        ->assertDontSee('Scheduled Transaction');
});

test('switching off unknown hides only untagged transactions', function () {
    [$user, $family, $debit_account] = createFamilyWithAccounts();
    $untagged = createTransaction($debit_account, 'Untagged Transaction', TransactionStatuses::PAID);
    $scheduled = createTransaction($debit_account, 'Scheduled Transaction', TransactionStatuses::PAID);

    $scheduled_transaction = ScheduledTransaction::create([
        'family_id' => $family->id,
        'signature' => (string) Str::uuid(),
        'description' => 'Rent',
        'start_date' => '2026-01-01',
        'expected_date' => '2026-08-05',
        'expected_amount' => -100.0,
        'type' => TransactionTypes::DEBIT_CARD_PAYMENT->value,
    ]);
    $scheduled_transaction->transactions()->attach($scheduled->id, ['sum_to_balance' => true]);

    Carbon::setTestNow('2026-08-15');
    $this->actingAs($user);
    session(['current_family_id' => $family->id]);

    Livewire::test('pages::transactions')
        ->call('toggleFilterOption', 'tag_filter', 'unknown')
        ->assertSee('Scheduled Transaction')
        ->assertDontSee('Untagged Transaction');
});

/**
 * @return array{0: User, 1: Family, 2: Account, 3: Account}
 */
function createFamilyWithAccounts(): array
{
    $user = User::factory()->create();
    $family = Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
    $user->families()->attach($family->id);

    $debit_account = Account::create([
        'family_id' => $family->id,
        'bank' => Banks::cases()[0]->value,
        'name' => 'Checking',
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);

    $credit_account = Account::create([
        'family_id' => $family->id,
        'bank' => Banks::cases()[0]->value,
        'name' => 'Credit Card',
        'type' => AccountTypes::CREDIT_CARD->value,
    ]);

    return [$user, $family, $debit_account, $credit_account];
}

function createTransaction(Account $account, string $description, TransactionStatuses $status): Transaction
{
    return Transaction::create([
        'account_id' => $account->id,
        'description' => $description,
        'type' => $account->type === AccountTypes::CREDIT_CARD
            ? TransactionTypes::CREDIT_CARD_PAYMENT->value
            : TransactionTypes::DEBIT_CARD_PAYMENT->value,
        'amount' => -100.0,
        'status' => $status->value,
        'payment_date' => '2026-08-10',
        'debit_date' => $account->type === AccountTypes::CREDIT_CARD ? '2026-08-10' : null,
    ]);
}
