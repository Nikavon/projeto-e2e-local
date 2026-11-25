<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Enums\TransactionTypes;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait ScheduledTransactionValidationRules
{
    /**
     * Get the validation rules used to validate scheduled transactions
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function scheduledTransactionRules(): array
    {
        return [
            'family_id' => $this->familyIdRules(),
            'signature' => $this->signatureRules(),
            'description' => $this->descriptionRules(),
            'start_date' => $this->startDateRules(),
            'end_date' => $this->endDateRules(),
            'expected_date' => $this->expectedDateRules(),
            'expected_amount' => $this->expectedAmountRules(),
            'type' => $this->typeRules(),
        ];
    }

    /**
     * Get the validation rules used to validate family id.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function familyIdRules(): array
    {
        return ['required', 'integer', 'exists:families,id'];
    }

    /**
     * Get the validation rules used to validate signature.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function signatureRules(): array
    {
        return ['required', 'string', 'max:255'];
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
     * Get the validation rules used to validate start date.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function startDateRules(): array
    {
        return ['required', 'date', 'date_format:Y-m-d'];
    }

    /**
     * Get the validation rules used to validate end date.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function endDateRules(): array
    {
        return ['nullable', 'date', 'date_format:Y-m-d', 'after_or_equal:start_date'];
    }

    /**
     * Get the validation rules used to validate expected date.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function expectedDateRules(): array
    {
        return ['required', 'date', 'date_format:Y-m-d'];
    }

    /**
     * Get the validation rules used to validate expected amount.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function expectedAmountRules(): array
    {
        return ['required', 'numeric'];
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
}
