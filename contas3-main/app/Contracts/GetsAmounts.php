<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Family;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

interface GetsAmounts
{
    /**
     * Get the amount on specific month for the specific family. Schedulers contribute to the
     * amount unless $include_scheduled_transactions is false; plannings only contribute when
     * $include_planned_transactions is true.
     */
    public function getAmountOnMonthByFamily(Family $family, int $month, int $year, bool $include_scheduled_transactions = true, bool $include_planned_transactions = false): float;

    /**
     * Get the total entries amount for the specific family on specificy month. Schedulers
     * contribute to the amount unless $include_scheduled_transactions is false; plannings only
     * contribute when $include_planned_transactions is true.
     */
    public function getTotalEntriesAmount(Family $family, int $month, int $year, bool $include_scheduled_transactions = true, bool $include_planned_transactions = false): float;

    /**
     * Get the total exits amount for the specific family on specificy month. Schedulers
     * contribute to the amount unless $include_scheduled_transactions is false; plannings only
     * contribute when $include_planned_transactions is true.
     */
    public function getTotalExitsAmount(Family $family, int $month, int $year, bool $include_scheduled_transactions = true, bool $include_planned_transactions = false): float;

    /**
     * Get the total entries amount for the specific family on specificy month, split by where
     * the money comes from. The three values always sum to getTotalEntriesAmount() called with
     * the same arguments.
     *
     * @return array{scheduled: float, planned: float, unknown: float}
     */
    public function getTotalEntriesAmountByOrigin(Family $family, int $month, int $year, bool $include_scheduled_transactions = true, bool $include_planned_transactions = false): array;

    /**
     * Get the total exits amount for the specific family on specificy month, split by where the
     * money comes from. The three values always sum to getTotalExitsAmount() called with the
     * same arguments.
     *
     * @return array{scheduled: float, planned: float, unknown: float}
     */
    public function getTotalExitsAmountByOrigin(Family $family, int $month, int $year, bool $include_scheduled_transactions = true, bool $include_planned_transactions = false): array;

    /**
     * Gets amount on each day of the month for the specific family. Schedulers contribute to
     * the amount unless $include_scheduled_transactions is false; plannings only contribute
     * when $include_planned_transactions is true.
     */
    public function getAmountByDayOfMonthByFamily(Family $family, int $month, int $year, bool $include_scheduled_transactions = true, bool $include_planned_transactions = false): Collection;

    /**
     * Get the signed income and outcome totals for each calendar week of the month, clamped to
     * the month's bounds (so the first and last buckets can be shorter than 7 days). Schedulers
     * contribute to the week of their expected_date unless $include_scheduled_transactions is
     * false; plannings spread their amount evenly across every day of the month, unless
     * $include_planned_transactions is false. Summing every week's income (or outcome) equals
     * getTotalEntriesAmount() (or getTotalExitsAmount()) called with the same arguments.
     *
     * @return Collection<int, array{start: CarbonInterface, end: CarbonInterface, income: float, outcome: float}>
     */
    public function getEntriesAndExitsAmountByWeekOfMonthByFamily(Family $family, int $month, int $year, bool $include_scheduled_transactions = true, bool $include_planned_transactions = false): Collection;

    /**
     * Get each account's signed outcome total for the month, keyed by account id, seeded at 0.0
     * for every account the family currently has. Deliberately ignores schedulers and plannings
     * entirely - they belong to the family, not to any one account.
     *
     * @return array<int, float>
     */
    public function getExitsAmountByAccountByMonthByFamily(Family $family, int $month, int $year): array;
}
