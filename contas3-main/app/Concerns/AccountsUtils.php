<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Enums\AccountTypes;
use App\Enums\Banks;
use DateTimeInterface;
use InvalidArgumentException;

trait AccountsUtils
{
    protected function prepareBank(mixed $bank): string
    {
        if (is_string($bank)) {
            return $bank;
        }

        if ($bank instanceof Banks) {
            return $bank->value;
        }

        throw new InvalidArgumentException('Invalid bank value');
    }

    protected function prepareType(mixed $type): string
    {
        if (is_string($type)) {
            return $type;
        }

        if ($type instanceof AccountTypes) {
            return $type->value;
        }

        throw new InvalidArgumentException('Invalid account type value');
    }

    protected function prepareDueDate(mixed $due_date): ?string
    {
        if ($due_date === null) {
            return null;
        }

        if ($due_date instanceof DateTimeInterface) {
            return $due_date->format('Y-m-d');
        }

        if (is_string($due_date)) {
            return $due_date;
        }

        throw new InvalidArgumentException('Invalid due date value');
    }

    protected function prepareClosingDate(mixed $closing_date): ?string
    {
        if ($closing_date === null) {
            return null;
        }

        if ($closing_date instanceof DateTimeInterface) {
            return $closing_date->format('Y-m-d');
        }

        if (is_string($closing_date)) {
            return $closing_date;
        }

        throw new InvalidArgumentException('Invalid closing date value');
    }

    private function isCreditCard(mixed $type): bool
    {
        return $this->prepareType($type) === AccountTypes::CREDIT_CARD->value;
    }
}
