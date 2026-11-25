<?php

namespace App\Models;

use App\Enums\AccountTypes;
use App\Enums\Banks;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'description', 'bank', 'family_id', 'type', 'due_date', 'closing_date'])]
class Account extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'type' => AccountTypes::class,
            'bank' => Banks::class,
            'due_date' => 'datetime:Y-m-d',
            'closing_date' => 'datetime:Y-m-d',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
