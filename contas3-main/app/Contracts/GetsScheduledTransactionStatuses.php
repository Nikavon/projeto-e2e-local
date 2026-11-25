<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\ScheduledTransactionPaymentStatuses;
use App\Models\ScheduledTransaction;
use Carbon\CarbonInterface;

interface GetsScheduledTransactionStatuses
{
    /**
     * Get the payment status of the scheduled transaction. Needs the target date to calculate if
     * overdue or not and the expected payment month and year, because in some cases the scheduled
     * transaction contains a expected date on the past.
     */
    public function getPaymentStatus(ScheduledTransaction $scheduledTransaction, int $expected_payment_month, int $expected_payment_year, CarbonInterface $targetDate): ScheduledTransactionPaymentStatuses;
}
