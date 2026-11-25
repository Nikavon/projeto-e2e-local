<?php

declare(strict_types=1);

namespace App\Concerns;

use Carbon\Carbon;

trait ScheduledTransactionsUtils
{
    private function prepateStartDate(mixed $start_date): string
    {
        if ($start_date instanceof Carbon) {
            return $start_date->copy()->startOfMonth()->format('Y-m-d');
        }

        return Carbon::parse($start_date)->startOfMonth()->format('Y-m-d');
    }

    private function prepareEndDate(mixed $end_date): ?string
    {
        if (is_null($end_date)) {
            return null;
        }

        if ($end_date instanceof Carbon) {
            return $end_date->copy()->endOfMonth()->format('Y-m-d');
        }

        return Carbon::parse($end_date)->endOfMonth()->format('Y-m-d');
    }

    public function generateSignature()
    {
        return random_sha256();
    }
}
