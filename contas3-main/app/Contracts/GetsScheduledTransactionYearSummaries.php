<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\ScheduledTransactionPaymentStatuses;
use App\Enums\TransactionTypes;
use App\Models\Family;
use App\Models\ScheduledTransaction;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

interface GetsScheduledTransactionYearSummaries
{
    /**
     * Summarize every logical scheduler of the family across the twelve months of a year,
     * grouped by signature. One logical scheduler can be several rows within a single year,
     * because editing one month splits the row into up to three, so description, type,
     * expected_amount and expected_date may legitimately differ from month to month - never
     * group by row id.
     *
     * A month entry is null when no row covers that month: the scheduler simply was not
     * scheduled then, which is a distinct fourth state from paid, pending and overdue.
     * description, type and expected_amount at the top level are taken from the row covering
     * the latest month of the year that the scheduler covers.
     *
     * @return Collection<array{
     *     signature: string,
     *     description: string,
     *     type: TransactionTypes,
     *     expected_amount: float,
     *     final_value: float,
     *     months: array<int, ?array{
     *         scheduled_transaction: ScheduledTransaction,
     *         status: ScheduledTransactionPaymentStatuses,
     *         expected_amount: float,
     *         final_value: float,
     *         actual_value: float
     *     }>,
     *     total_expected_amount: float,
     *     total_final_value: float,
     *     total_actual_value: float,
     *     status_counts: array<string, int>
     * }>
     */
    public function getScheduledTransactionYearSummariesByFamily(Family $family, int $year, CarbonInterface $target_date): Collection;
}
