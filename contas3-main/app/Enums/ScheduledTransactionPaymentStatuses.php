<?php

declare(strict_types=1);

namespace App\Enums;

enum ScheduledTransactionPaymentStatuses: string
{
    case PAID = 'paid';
    case PENDING = 'pending';
    case OVERDUE = 'overdue';
}
