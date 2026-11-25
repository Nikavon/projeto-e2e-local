<?php

declare(strict_types=1);

namespace App\Concerns\Live;

use App\Models\Family;
use Flux\Flux;

trait WithCheckAccountsExistence
{
    protected function checkAccountsExistence(Family $family)
    {
        if ($family->accounts->isEmpty()) {
            Flux::toast(
                heading: 'No accounts found',
                text: 'Please create an account before adding transactions.',
                variant: 'warning',
                duration: 0,
            );
        }
    }
}
