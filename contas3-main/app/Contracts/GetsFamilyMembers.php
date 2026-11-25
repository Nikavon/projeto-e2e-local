<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Family;
use Illuminate\Support\Collection;

interface GetsFamilyMembers
{
    /**
     * Get all members of a family.
     */
    public function getFamilyMembers(Family $family): Collection;
}
