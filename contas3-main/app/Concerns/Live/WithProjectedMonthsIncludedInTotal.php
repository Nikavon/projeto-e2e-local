<?php

declare(strict_types=1);

namespace App\Concerns\Live;

use Livewire\Attributes\Session;

trait WithProjectedMonthsIncludedInTotal
{
    #[Session(key: 'projected_months_included_in_total')]
    public $projected_months_included_in_total = true;
}
