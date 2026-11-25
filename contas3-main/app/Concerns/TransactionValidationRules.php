<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait TransactionValidationRules
{
    /**
     * Get the validation rules used to validate transactions
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function transactionRules(): array
    {
        return [
            'description' => $this->descriptionRules(),
            'amount' => $this->amountRules(),
            'payment_date' => $this->paymentDateRules(),
            'account_id' => $this->accountRules(),
            'type' => $this->typeRules(),
            'status' => $this->statusRules(),
            'import_hash' => $this->importHashRules(),
            'debit_date' => $this->debitDateRules(),
        ];
    }

    /**
     * Get the validation rules used to validate description.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function descriptionRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate amount.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function amountRules(): array
    {
        return ['required', 'numeric'];
    }

    /**
     * Get the validation rules used to validate payment date.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function paymentDateRules(): array
    {
        return ['nullable', 'date'];
    }

    /**
     * Get the validation rules used to validate account_id.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function accountRules(): array
    {
        return ['required', 'exists:accounts,id'];
    }

    /**
     * Get the validation rules used to validate type.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function typeRules(): array
    {
        return ['required', Rule::enum(TransactionTypes::class)];
    }

    /**
     * Get the validation rules used to validate status.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function statusRules(): array
    {
        return ['required', Rule::enum(TransactionStatuses::class)];
    }

    /**
     * Get the validation rules used to validate import_hash.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function importHashRules(): array
    {
        return ['nullable', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate debit_date.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function debitDateRules(): array
    {
        return ['nullable', 'date'];
    }
}
