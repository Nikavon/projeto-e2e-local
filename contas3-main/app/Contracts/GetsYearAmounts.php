<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Family;

interface GetsYearAmounts
{
    /**
     * Every monthly figure the year report needs, computed in one pass over the year's
     * transactions, schedulers and plannings. All amounts are signed, so outcome is negative,
     * matching GetsAmounts and the amount column itself. months, income_by_origin and
     * outcome_by_origin are indexed 1-12 and always contain all twelve keys.
     *
     * Each month's net is calculated exactly like GetsAmounts::getAmountOnMonthByFamily() with
     * the same flags, so the twelve values reconcile one-for-one with the home page; income and
     * outcome likewise reconcile with getTotalEntriesAmount()/getTotalExitsAmount().
     *
     * cumulative is the running sum of net across the year. It opens at zero on January 1st:
     * monthly balances never carry over in this app, so a year has no opening balance inherited
     * from the previous one.
     *
     * @return array{
     *     months: array<int, array{income: float, outcome: float, net: float}>,
     *     cumulative: array<int, float>,
     *     income_by_origin: array<int, array{scheduled: float, planned: float, unknown: float}>,
     *     outcome_by_origin: array<int, array{scheduled: float, planned: float, unknown: float}>
     * }
     */
    public function getYearFiguresByFamily(Family $family, int $year, bool $include_scheduled_transactions = true, bool $include_planned_transactions = false): array;

    /**
     * The outcome of each account for each month of the year, as [account_id][1..12] => float,
     * signed (negative). Only recorded transactions are counted: schedulers and plannings belong
     * to a family and have no account, so they never appear here and the include-schedulers /
     * include-plannings flags have no effect on this figure. Every account the family currently
     * owns gets a row, even an all-zero one; transactions of a removed account are excluded,
     * exactly as they are on the monthly views.
     *
     * @return array<int, array<int, float>>
     */
    public function getExitsAmountByAccountByMonthOfYearByFamily(Family $family, int $year): array;
}
