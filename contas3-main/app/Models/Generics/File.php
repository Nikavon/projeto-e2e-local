<?php

declare(strict_types=1);

namespace App\Models\Generics;

use Carbon\CarbonInterface;

class File
{
    public function __construct(
        public string $name,
        public string $path,
        public CarbonInterface $created_at,
        public float $size,
        public string $hash,
        public ?CarbonInterface $updated_at = null,
    ) {}
}
