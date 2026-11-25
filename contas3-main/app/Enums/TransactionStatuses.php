<?php

declare(strict_types=1);

namespace App\Enums;

enum TransactionStatuses: string
{
    case CANCELED = 'canceled';
    case PAID = 'paid';
    case PENDING = 'pending';
    case RECEIVED = 'received';
    case SCHEDULED = 'scheduled';
}
