<?php

namespace Tests\Feature\EditsAccountsTest;

use App\Contracts\EditsAccounts;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Models\Account;
use App\Models\Family;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function createFamily(): Family
{
    return Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
}

function createAccount(Family $family): Account
{
    return Account::create([
        'family_id' => $family->id,
        'bank' => Banks::NUBANK->value,
        'name' => 'Old Name',
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);
}

test('it updates the account fields', function () {
    $family = createFamily();
    $account = createAccount($family);

    $updated = app(EditsAccounts::class)->editAccount([
        'id' => $account->id,
        'name' => 'New Name',
        'description' => 'New Description',
        'bank' => Banks::CAIXA->value,
        'family_id' => $family->id,
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);

    expect($updated->name)->toEqual('New Name');
    expect($updated->description)->toEqual('New Description');
    expect($updated->bank)->toEqual(Banks::CAIXA);
    $this->assertDatabaseHas('accounts', [
        'id' => $account->id,
        'name' => 'New Name',
        'bank' => Banks::CAIXA->value,
    ]);
});

test('it fails validation when id is missing', function () {
    $family = createFamily();

    $this->expectException(ValidationException::class);

    app(EditsAccounts::class)->editAccount([
        'name' => 'New Name',
        'bank' => Banks::CAIXA->value,
        'family_id' => $family->id,
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);
});

test('it fails validation when id does not exist', function () {
    $family = createFamily();

    $this->expectException(ValidationException::class);

    app(EditsAccounts::class)->editAccount([
        'id' => 999999,
        'name' => 'New Name',
        'bank' => Banks::CAIXA->value,
        'family_id' => $family->id,
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);
});

test('it throws when type is missing', function () {
    $family = createFamily();
    $account = createAccount($family);

    $this->expectException(\Exception::class);
    $this->expectExceptionMessage('Account type is required');

    app(EditsAccounts::class)->editAccount([
        'id' => $account->id,
        'name' => 'New Name',
        'bank' => Banks::CAIXA->value,
        'family_id' => $family->id,
    ]);
});
