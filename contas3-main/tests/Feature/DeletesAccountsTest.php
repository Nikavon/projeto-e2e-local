<?php

namespace Tests\Feature\DeletesAccountsTest;

use App\Contracts\DeletesAccounts;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Models\Account;
use App\Models\Family;
use Illuminate\Database\Eloquent\ModelNotFoundException;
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
        'bank' => Banks::NUBANK->value,
        'name' => 'Test Account',
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);
}

test('it soft deletes the account', function () {
    $family = createFamily();
    $account = createAccount($family);

    app(DeletesAccounts::class)->deleteAccount($account->id);

    $this->assertSoftDeleted('accounts', ['id' => $account->id]);
});

test('it throws when account does not exist', function () {
    $this->expectException(ModelNotFoundException::class);

    app(DeletesAccounts::class)->deleteAccount(999999);
});
