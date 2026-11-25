<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Family;
use App\Models\Transaction;
use Illuminate\Support\Collection;

interface GetsTransactions
{
    /**
     * Get transactions by month and year for a given family.
     *
     * @return Collection<Transaction>
     */
    public function getTransactionsByMonthByFamily(Family $family, int $month, int $year): Collection;

    /**
     * Get entries transactions by month and year for a given family.
     *
     * @return Collection<Transaction>
     */
    public function getEntriesTransactionsByMonthByFamily(Family $family, int $month, int $year): Collection;

    /**
     * Get exits transactions by month and year for a given family.
     *
     * @return Collection<Transaction>
     */
    public function getExitsTransactionsByMonthByFamily(Family $family, int $month, int $year): Collection;

    /**
     * Get the transactions related to a scheduled transaction by its signature, month and year
     *
     * @return Collection<Transaction>
     */
    public function getTransactionsByScheduledTransactionSignature(string $signature, int $month, int $year): Collection;

    /**
     * Get every transaction of the family that falls in the given year, grouped by the month
     * (1-12) it belongs to. Currency accounts bucket by payment_date and credit cards by
     * debit_date, exactly like getTransactionsByMonthByFamily(), so a credit card purchase made
     * in December that is only debited in January belongs to the following year. Months with no
     * transaction are present with an empty collection.
     *
     * @return Collection<int, Collection<Transaction>>
     */
    public function getTransactionsByYearByFamily(Family $family, int $year): Collection;

    /**
     * Get the exits transactions of the year with the largest amounts, most negative first.
     * $until_month truncates the year at the end of that month; null covers the whole year.
     *
     * @return Collection<Transaction>
     */
    public function getBiggestExitsTransactionsByYearByFamily(Family $family, int $year, int $limit = 5, ?int $until_month = null): Collection;

    /**
     * Get the entries transactions of the year with the largest amounts, most positive first.
     * $until_month truncates the year at the end of that month; null covers the whole year.
     *
     * @return Collection<Transaction>
     */
    public function getBiggestEntriesTransactionsByYearByFamily(Family $family, int $year, int $limit = 5, ?int $until_month = null): Collection;

    /**
     * Get the exits transactions of the month with the largest amounts, most negative first.
     *
     * @return Collection<Transaction>
     */
    public function getBiggestExitsTransactionsByMonthByFamily(Family $family, int $month, int $year, int $limit = 5): Collection;

    /**
     * Get the entries transactions of the month with the largest amounts, most positive first.
     *
     * @return Collection<Transaction>
     */
    public function getBiggestEntriesTransactionsByMonthByFamily(Family $family, int $month, int $year, int $limit = 5): Collection;
}
