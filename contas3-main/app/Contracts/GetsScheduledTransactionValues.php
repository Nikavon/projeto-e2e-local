<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\ScheduledTransaction;
use Carbon\CarbonInterface;

interface GetsScheduledTransactionValues
{
    /**
     * Get the balance of the scheduled transaction.
     */
    public function getScheduledTransactionBalance(ScheduledTransaction $scheduledTransaction): float;

    /**
     * Get the final value of the scheduled transaction: its expected_amount, adjusted by every
     * sum_to_balance-linked transaction. A linked transaction running the same direction as the
     * scheduler counts as a (partial) payment and never lowers the final value below
     * expected_amount; a linked transaction running the opposite direction raises what the
     * scheduler still has to cover instead.
     */
    public function getScheduledTransactionFinalValue(ScheduledTransaction $scheduledTransaction): float;

    /**
     * Get how much of the scheduler has actually been paid or received: the signed sum of every
     * sum_to_balance-linked transaction, unclamped. Unlike getScheduledTransactionFinalValue(),
     * this is not floored/ceiled at expected_amount, so an untouched scheduler reads 0.00 rather
     * than its whole expected amount. It is exactly
     * expected_amount - getScheduledTransactionBalance().
     */
    public function getScheduledTransactionActualValue(ScheduledTransaction $scheduledTransaction): float;

    /**
     * Get the date the scheduler was actually paid or received on: the latest debit_date (or
     * payment_date, for a currency account) among its sum_to_balance-linked transactions, or
     * null if none is linked yet.
     */
    public function getScheduledTransactionActualDate(ScheduledTransaction $scheduledTransaction): ?CarbonInterface;
}
