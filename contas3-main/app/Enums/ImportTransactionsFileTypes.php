<?php

declare(strict_types=1);

namespace App\Enums;

enum ImportTransactionsFileTypes: string
{
    case NUBANK_CARD = 'nubank_card';
    case NUBANK_CURRENCY = 'nubank_currency';
}
