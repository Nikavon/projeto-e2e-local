<?php

namespace App\Models;

use App\Enums\TransactionTypes;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable('family_id', 'signature', 'description', 'start_date', 'end_date', 'expected_date', 'expected_amount', 'type')]
class ScheduledTransaction extends Model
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
            'type' => TransactionTypes::class,
            'start_date' => 'datetime:Y-m-d',
            'end_date' => 'datetime:Y-m-d',
            'expected_date' => 'datetime:Y-m-d',
        ];
    }

    public function shortSignature(): string
    {
        return Str::of($this->signature)->limit(7, '');
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function transactions(): BelongsToMany
    {
        return $this->belongsToMany(Transaction::class, 'transaction_sync_with_schedulers')
            ->using(TransactionSyncWithScheduler::class)
            ->withPivot('sum_to_balance')
            ->withTimestamps();
    }
}
