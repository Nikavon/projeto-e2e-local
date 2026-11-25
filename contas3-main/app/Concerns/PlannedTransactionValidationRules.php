<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Enums\FlowTypes;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait PlannedTransactionValidationRules
{
    use ScheduledTransactionValidationRules;

    /**
     * Get the validation rules used to validate planned transactions. Unlike a scheduled
     * transaction, a planned transaction is typed with FlowTypes (income/outcome) instead of
     * the full TransactionTypes enum, since it represents a budget direction rather than a
     * specific payment channel, and several linked transactions of either direction can still
     * be synced against it.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function plannedTransactionRules(): array
    {
        return [
            'family_id' => $this->familyIdRules(),
            'signature' => $this->signatureRules(),
            'description' => $this->descriptionRules(),
            'start_date' => $this->startDateRules(),
            'end_date' => $this->endDateRules(),
            'expected_amount' => $this->expectedAmountRules(),
            'type' => ['required', Rule::enum(FlowTypes::class)],
        ];
    }
}
