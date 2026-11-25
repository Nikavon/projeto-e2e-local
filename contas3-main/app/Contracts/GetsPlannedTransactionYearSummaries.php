<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\FlowTypes;
use App\Models\Family;
use App\Models\PlannedTransaction;
use Illuminate\Support\Collection;

interface GetsPlannedTransactionYearSummaries
{
    /**
     * Summarize every logical planning of the family across the twelve months of a year,
     * grouped by signature. One logical planning can be several rows within a single year,
     * because editing one month splits the row into up to three, so description, type and
     * expected_amount may legitimately differ from month to month - never group by row id.
     *
     * A month entry is null when no row covers that month: the planning simply had no budget
     * that month. description, type and expected_amount at the top level are taken from the
     * row covering the latest month of the year that the planning covers.
     *
     * actual uses the unclamped getPlannedTransactionActualValue(), never
     * getPlannedTransactionFinalValue() - the final value is floored/ceiled at the planned
     * amount, so using it as "actual" would make every planning read as fully spent.
     *
     * @return Collection<array{
     *     signature: string,
     *     description: string,
     *     type: FlowTypes,
     *     expected_amount: float,
     *     months: array<int, ?array{
     *         planned_transaction: PlannedTransaction,
     *         planned: float,
     *         actual: float
     *     }>,
     *     total_planned: float,
     *     total_actual: float
     * }>
     */
    public function getPlannedTransactionYearSummariesByFamily(Family $family, int $year): Collection;
}
