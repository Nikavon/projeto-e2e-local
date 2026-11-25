<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class TransactionSyncWithPlanning extends Pivot
{
    protected $table = 'transaction_sync_with_plannings';

    public $incrementing = true;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sum_to_balance' => 'boolean',
        ];
    }
}
