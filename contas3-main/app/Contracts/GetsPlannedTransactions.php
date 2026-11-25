<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Family;
use App\Models\PlannedTransaction;
use Illuminate\Support\Collection;

interface GetsPlannedTransactions
{
    /**
     * Get all relevant planned transactions for a given family, month and year.
     *
     * @return Collection<PlannedTransaction>
     */
    public function getPlannedTransactionsByMonthByFamily(Family $family, int $month, int $year): Collection;

    /**
     * Retrieve the relevant planned transaction. The relevant planned transaction is the actual planned transaction that is
     * active on the specified month and year, the one that ends before the specified month and
     * year and the one that starts after the specified month and year.
     */
    public function findPlannedTransaction(string $signature, int $month, int $year): ?PlannedTransaction;

    /**
     * Get every planned transaction row that covers at least one month of the given year,
     * grouped by the months (1-12) it covers. The same row appears under every month it covers,
     * and one logical planning - one signature - can appear as several different rows across the
     * year, because editing a single month splits the row into up to three. Months no row covers
     * are present with an empty collection.
     *
     * @return Collection<int, Collection<PlannedTransaction>>
     */
    public function getPlannedTransactionsByYearByFamily(Family $family, int $year): Collection;
}
