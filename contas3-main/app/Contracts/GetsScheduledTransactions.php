<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Family;
use App\Models\ScheduledTransaction;
use Illuminate\Support\Collection;

interface GetsScheduledTransactions
{
    /**
     * Get all relevant scheduled transactions for a given family, month and year.
     *
     * @return Collection<ScheduledTransaction>
     */
    public function getScheduledTransactionsByMonthByFamily(Family $family, int $month, int $year): Collection;

    /**
     * Retrieve the relevant scheduled transaction. The relevant scheduled transaction are the
     * actualy scheduled transaction that is active on the specified month and year, the one
     * that ends before the specified month and year and the one that starts after the specified
     * month and year.
     */
    public function findScheduledTransaction(string $signature, int $month, int $year): ?ScheduledTransaction;

    /**
     * Get every scheduled transaction row that covers at least one month of the given year,
     * grouped by the months (1-12) it covers. The same row appears under every month it covers,
     * and one logical scheduler - one signature - can appear as several different rows across
     * the year, because editing a single month splits the row into up to three. Months no row
     * covers are present with an empty collection.
     *
     * @return Collection<int, Collection<ScheduledTransaction>>
     */
    public function getScheduledTransactionsByYearByFamily(Family $family, int $year): Collection;
}
