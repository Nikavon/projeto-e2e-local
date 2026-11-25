<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Family;

interface DeletesFamilies
{
    /**
     * Delete the given family.
     */
    public function deleteFamily(Family $family): void;
}
