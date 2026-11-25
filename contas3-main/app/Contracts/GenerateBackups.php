<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Generics\File;

interface GenerateBackups
{
    /**
     * Generates a backup of the application's data and returns created backup file object.
     */
    public function generateDatabaseBackup(): File;
}
