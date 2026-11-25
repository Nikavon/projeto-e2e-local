<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['name', 'invite_code'])]
class Family extends Model
{
    use SoftDeletes;

    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    public function shortInviteCode(): string
    {
        return Str::of($this->invite_code)->substr(0, 8);
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function scheduled_transactions(): HasMany
    {
        return $this->hasMany(ScheduledTransaction::class);
    }

    public function planned_transactions(): HasMany
    {
        return $this->hasMany(PlannedTransaction::class);
    }

    public function transactions(): HasManyThrough
    {
        return $this->through('accounts')->has('transactions');
    }
}
