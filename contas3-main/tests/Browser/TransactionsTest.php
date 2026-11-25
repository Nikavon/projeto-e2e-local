<?php

namespace Tests\Browser\TransactionsTest;

use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Enums\TransactionTypes;
use App\Models\Account;
use App\Models\Family;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Fictitious test data: one user who belongs to one family with one bank
 * account. Nothing here touches real people, banks or services.
 */
function createUserWithAccount(): User
{
    $user = User::factory()->create(['email' => 'maria@example.com']);
    $family = Family::create(['name' => 'Família Teste', 'invite_code' => (string) Str::uuid()]);
    $user->families()->attach($family->id);

    Account::create([
        'family_id' => $family->id,
        'bank' => Banks::cases()[0]->value,
        'name' => 'Conta Corrente Teste',
        'type' => AccountTypes::CURRENCY_ACCOUNT->value,
    ]);

    return $user;
}

/**
 * Signs in through the real login form and opens the "new transaction" form
 * the way a user does: sidebar "Transactions", then "Single Transaction".
 *
 * Going straight to /transactions/add right after login is NOT used on
 * purpose: the app picks the current family in a follow-up Livewire request
 * from /home, and opening /transactions/add before that finishes crashes the
 * page with a 500 (checkAccountsExistence() receives a null family). That bug
 * was found by these browser tests — see docs/testes-e2e/reflexao.md.
 */
function openNewTransactionForm()
{
    return visit('/login')
        ->type('email', 'maria@example.com')
        ->type('password', 'password')
        ->press('@login-button')
        ->assertPathIs('/home')
        ->click('Transactions')
        ->assertPathIs('/transactions')
        ->click('Single Transaction')
        ->assertPathIs('/transactions/add')
        ->assertSee('Enter the details of the transaction you want to add.');
}

/*
| Cenário 1 — fluxo principal: criar uma transação e consultá-la na lista.
*/
test('a signed-in user can add a transaction and then see it in the list', function () {
    createUserWithAccount();

    $page = openNewTransactionForm()
        ->type('input[placeholder="e.g. Grocery shopping"]', 'Mercado do mês')
        ->clear('[wire\:model="amount"]')
        ->type('[wire\:model="amount"]', '150.00')
        ->click('Pix Sent')
        ->press('@add-transaction-button');

    // assertSee waits for the text, so it also waits for the redirect to the list.
    $page->assertSee('Mercado do mês')
        ->assertPathIs('/transactions')
        ->assertNoJavaScriptErrors()
        ->screenshot(filename: 'cenario-1-transacao-na-lista');

    $this->assertDatabaseHas('transactions', [
        'description' => 'Mercado do mês',
        'type' => TransactionTypes::PIX_SENT->value,
    ]);
});

/*
| Cenário 2 — caso negativo: enviar o formulário sem o campo obrigatório.
*/
test('a transaction without a description is rejected and nothing is saved', function () {
    createUserWithAccount();

    $page = openNewTransactionForm()
        ->clear('input[placeholder="e.g. Grocery shopping"]')
        ->press('@add-transaction-button');

    $page->assertPathIs('/transactions/add')
        ->assertSee('The description field is required.')
        ->assertNoJavaScriptErrors()
        ->screenshot(filename: 'cenario-2-descricao-obrigatoria');

    $this->assertDatabaseCount('transactions', 0);
});
