<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\AccountsUtils;
use App\Concerns\AccountValidationRules;
use App\Contracts\CreatesNewAccounts;
use App\Contracts\DeletesAccounts;
use App\Contracts\EditsAccounts;
use App\Models\Account;
use Exception;
use Illuminate\Support\Facades\Validator;
use Override;

class ManageAccount implements CreatesNewAccounts, DeletesAccounts, EditsAccounts
{
    use AccountsUtils, AccountValidationRules;

    #[Override]
    public function createAccount(array $input): Account
    {
        Validator::make($input, $this->accountRules($this->isCreditCard($input['type'] ?? throw new Exception('Account type is required'))))->validate();

        return Account::create([
            'name' => $input['name'],
            'description' => $input['description'] ?? null,
            'bank' => $this->prepareBank($input['bank']),
            'family_id' => $input['family_id'],
            'type' => $this->prepareType($input['type']),
            'due_date' => $this->prepareDueDate($input['due_date'] ?? null),
            'closing_date' => $this->prepareClosingDate($input['closing_date'] ?? null),
        ]);
    }

    #[Override]
    public function deleteAccount(int $id): void
    {
        $account = Account::findOrFail($id);
        $account->delete();
    }

    #[Override]
    public function editAccount(array $input): Account
    {
        Validator::make($input, [
            ...$this->accountRules($this->isCreditCard($input['type'] ?? throw new Exception('Account type is required'))),
            'id' => ['required', 'integer', 'exists:accounts,id'],
        ])->validate();

        $account = Account::findOrFail($input['id']);
        $account->update([
            'name' => $input['name'],
            'description' => $input['description'] ?? null,
            'bank' => $this->prepareBank($input['bank']),
            'family_id' => $input['family_id'],
            'type' => $this->prepareType($input['type']),
            'due_date' => $this->prepareDueDate($input['due_date'] ?? null),
            'closing_date' => $this->prepareClosingDate($input['closing_date'] ?? null),
        ]);

        return $account;
    }
}
