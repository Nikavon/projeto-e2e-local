<?php

declare(strict_types=1);

namespace App\Contracts;

interface CreatesNewFamilies
{
    /**
     * Validate and create a newly registered family.
     *
     * @param  array<string, string>  $input
     */
    public function createNewFamily(array $input);
}
