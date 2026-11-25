<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Generics\File;

interface RetrieveBackups
{
    /**
     * Retrieves a list of available database backups, ordered by creation date (newest first).
     *
     * @return array<File>
     */
    public function listDatabaseBackups(): array;

    /**
     * Find database backup file by name. Throws a exception if file doesn't exists
     */
    public function findDatabaseBackupByName(string $file): File;

    /**
     * Initiates the download of the specified backup file.
     */
    public function downloadBackup(File $file): mixed;
}
