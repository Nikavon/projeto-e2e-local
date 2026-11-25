<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Enums\AccountTypes;
use App\Enums\Banks;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait AccountValidationRules
{
    /**
     * Get the validation rules used to validate bank accounts.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function accountRules(bool $is_credit_card = false): array
    {
        return [
            'name' => $this->nameRules(),
            'description' => $this->descriptionRules(),
            'bank' => $this->bankRules(),
            'family_id' => $this->familyRules(),
            'type' => $this->typeRules(),
            'due_date' => $this->dueDateRules($is_credit_card),
            'closing_date' => $this->closingDateRules($is_credit_card),
        ];
    }

    /**
     * Get the validation rules used to validate names.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate descriptions.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function descriptionRules(): array
    {
        return ['nullable', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate banks.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function bankRules(): array
    {
        return ['required', Rule::enum(Banks::class)];
    }

    /**
     * Get the validation rules used to validate family_id.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function familyRules(): array
    {
        return ['required', 'exists:families,id'];
    }

    /**
     * Get the validation rules used to validate account types.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function typeRules(): array
    {
        return ['required', Rule::enum(AccountTypes::class)];
    }

    /**
     * Get the validation rules used to validate due date.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function dueDateRules(bool $required = false): array
    {
        return [$required ? 'required' : 'nullable', 'date'];
    }

    /**
     * Get the validation rules used to validate closing date.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function closingDateRules(bool $required = false): array
    {
        return [$required ? 'required' : 'nullable', 'date'];
    }
}
