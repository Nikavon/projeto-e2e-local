<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Family;

interface EditsFamilies
{
    /**
     * Edit a family with the given input.
     *
     * @param  array<string, mixed>  $input
     */
    public function editFamily(array $input): Family;
}
