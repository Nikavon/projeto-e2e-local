<?php

namespace Tests\Feature\CreatesNewAccountsTest;

use App\Contracts\CreatesNewAccounts;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Models\Family;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function createFamily(): Family
{
    return Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
}

test('it creates a currency account', function () {
    $family = createFamily();

    $account = app(CreatesNewAccounts::class)->createAccount([
        'name' => 'My Wallet',
        'description' => 'Everyday spending',
        'bank' => Banks::NUBANK->value,
        'family_id' => $family->id,
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);

    $this->assertDatabaseHas('accounts', [
        'id' => $account->id,
        'name' => 'My Wallet',
        'description' => 'Everyday spending',
        'bank' => Banks::NUBANK->value,
        'family_id' => $family->id,
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);
    expect($account->due_date)->toBeNull();
    expect($account->closing_date)->toBeNull();
});

test('it creates a credit card account with due and closing dates', function () {
    $family = createFamily();

    $account = app(CreatesNewAccounts::class)->createAccount([
        'name' => 'My Credit Card',
        'bank' => Banks::CAIXA->value,
        'family_id' => $family->id,
        'type' => AccountTypes::CREDIT_CARD->value,
        'due_date' => '2026-08-10',
        'closing_date' => '2026-08-03',
    ]);

    expect($account->type)->toEqual(AccountTypes::CREDIT_CARD);
    expect($account->due_date->equalTo(Carbon::parse('2026-08-10')))->toBeTrue();
    expect($account->closing_date->equalTo(Carbon::parse('2026-08-03')))->toBeTrue();
});

test('it requires due date and closing date for credit card accounts', function () {
    $family = createFamily();

    $this->expectException(ValidationException::class);

    app(CreatesNewAccounts::class)->createAccount([
        'name' => 'My Credit Card',
        'bank' => Banks::CAIXA->value,
        'family_id' => $family->id,
        'type' => AccountTypes::CREDIT_CARD->value,
    ]);
});

test('it does not require due date and closing date for currency accounts', function () {
    $family = createFamily();

    $account = app(CreatesNewAccounts::class)->createAccount([
        'name' => 'My Wallet',
        'bank' => Banks::CAIXA->value,
        'family_id' => $family->id,
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);

    expect($account->id)->not->toBeNull();
});

test('it fails validation when required fields are missing', function () {
    $this->expectException(ValidationException::class);

    app(CreatesNewAccounts::class)->createAccount([
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);
});

test('it throws when type is missing', function () {
    $family = createFamily();

    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Account type is required');

    app(CreatesNewAccounts::class)->createAccount([
        'name' => 'My Wallet',
        'bank' => Banks::CAIXA->value,
        'family_id' => $family->id,
    ]);
});
