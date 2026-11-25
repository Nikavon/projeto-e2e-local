<?php

namespace App\Models;

use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable('account_id', 'description', 'amount', 'payment_date', 'type', 'status', 'import_hash', 'debit_date')]
class Transaction extends Model
{
    use SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TransactionStatuses::class,
            'type' => TransactionTypes::class,
            'payment_date' => 'datetime:Y-m-d',
            'debit_date' => 'datetime:Y-m-d',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function scheduled_transactions(): BelongsToMany
    {
        return $this->belongsToMany(ScheduledTransaction::class, 'transaction_sync_with_schedulers')
            ->using(TransactionSyncWithScheduler::class)
            ->withPivot('sum_to_balance')
            ->withTimestamps();
    }

    public function planned_transactions(): BelongsToMany
    {
        return $this->belongsToMany(PlannedTransaction::class, 'transaction_sync_with_plannings')
            ->using(TransactionSyncWithPlanning::class)
            ->withPivot('sum_to_balance')
            ->withTimestamps();
    }
}
