<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Generics\File;

interface RetrieveDatabasesDatas
{
    /**
     * Returns the current database file.
     */
    public function getDatabaseFile(): File;

    /**
     * Retrieves the current database path. Throws an exception if the database file is not found
     * or if the database connection is not using SQLite.
     */
    public function getDatabasePath(): string;

    /**
     * Generate a hash of the current database file content.
     */
    public function getDatabaseHash(): string;
}
