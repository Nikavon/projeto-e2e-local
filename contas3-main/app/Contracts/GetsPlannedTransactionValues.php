<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\PlannedTransaction;

interface GetsPlannedTransactionValues
{
    /**
     * Get the balance of the planned transaction.
     */
    public function getPlannedTransactionBalance(PlannedTransaction $planned_transaction): float;

    /**
     * Get the final value of the planned transaction: its expected_amount, adjusted by every
     * sum_to_balance-linked transaction. A linked transaction running the same direction as the
     * planning counts as a (partial) fulfillment and never lowers the final value below
     * expected_amount; a linked transaction running the opposite direction raises what the
     * planning still has to cover instead.
     */
    public function getPlannedTransactionFinalValue(PlannedTransaction $planned_transaction): float;

    /**
     * Get how much of the planning has actually been fulfilled: the signed sum of every
     * sum_to_balance-linked transaction, unclamped. Unlike getPlannedTransactionFinalValue(),
     * this is not floored/ceiled at expected_amount, so an untouched planning reads 0.00 rather
     * than its whole budget. It is exactly expected_amount - getPlannedTransactionBalance().
     */
    public function getPlannedTransactionActualValue(PlannedTransaction $planned_transaction): float;
}
