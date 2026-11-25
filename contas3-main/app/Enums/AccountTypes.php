<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountTypes: string
{
    case CURRENCY_ACCOUNT = 'currency_account';
    case CREDIT_CARD = 'credit_card';
}
