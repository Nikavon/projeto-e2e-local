<?php

declare(strict_types=1);

namespace App\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;

trait FamilyValidationRules
{
    /**
     * Get the validation rules used to validate family profiles.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function familyRules(): array
    {
        return [
            'name' => $this->nameRules(),
            'invite_code' => $this->inviteCodeRules(),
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
     * Get the validation rules used to validate invite codes.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function inviteCodeRules(): array
    {
        return ['required', 'string', 'max:255'];
    }
}
