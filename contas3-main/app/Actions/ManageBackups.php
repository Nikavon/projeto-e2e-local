<?php

declare(strict_types=1);

namespace App\Actions;

use App\Contracts\GenerateBackups;
use App\Contracts\RetrieveBackups;
use App\Contracts\RetrieveDatabasesDatas;
use App\Models\Generics\File;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Storage;
use Override;

class ManageBackups implements GenerateBackups, RetrieveBackups
{
    private const BACKUP_DIRECTORY = 'backups/database/';

    #[Override]
    public function generateDatabaseBackup(): File
    {
        $database_path = app(RetrieveDatabasesDatas::class)->getDatabasePath();

        $backup_path = self::BACKUP_DIRECTORY.short_sha256().'_'.now()->format('Y-m-d-H-i-s').'.sql';
        $database_contents = file_get_contents($database_path);

        if (! Storage::put($backup_path, $database_contents)) {
            throw new Exception('Failed to create backup file at '.$backup_path);
        }

        return new File(
            name: basename($backup_path),
            path: Storage::disk('local')->path($backup_path),
            created_at: Carbon::parse(filectime(Storage::disk('local')->path($backup_path))),
            size: Storage::size($backup_path),
            hash: hash_file('sha256', Storage::disk('local')->path($backup_path)),
            updated_at: Carbon::parse(filemtime(Storage::disk('local')->path($backup_path))),
        );
    }

    #[Override]
    public function findDatabaseBackupByName(string $file): File
    {
        $backup_path = self::BACKUP_DIRECTORY.$file;

        if (! Storage::exists($backup_path)) {
            throw new Exception('Backup file not found: '.$file);
        }

        return new File(
            name: basename($backup_path),
            path: Storage::disk('local')->path($backup_path),
            created_at: Carbon::parse(filectime(Storage::disk('local')->path($backup_path))),
            size: Storage::size($backup_path),
            hash: hash_file('sha256', Storage::disk('local')->path($backup_path)),
            updated_at: Carbon::parse(filemtime(Storage::disk('local')->path($backup_path))),
        );
    }

    #[Override]
    public function downloadBackup(File $file): mixed
    {
        $backup_path = self::BACKUP_DIRECTORY.$file->name;

        if (! Storage::exists($backup_path)) {
            throw new Exception('Backup file not found: '.$file->name);
        }

        $file_path = Storage::disk('local')->path($backup_path);

        if (! file_exists($file_path)) {
            throw new Exception('Backup file not found on disk: '.$file_path);
        }

        return Storage::disk('local')->download($backup_path);
    }

    #[Override]
    public function listDatabaseBackups(): array
    {
        $files = Storage::files(self::BACKUP_DIRECTORY);

        usort($files, function ($a, $b) {
            return Storage::lastModified($b) <=> Storage::lastModified($a);
        });

        return array_map(function ($file) {
            return new File(
                name: basename($file),
                path: Storage::disk('local')->path($file),
                created_at: Carbon::parse(filectime(Storage::disk('local')->path($file))),
                size: Storage::size($file),
                hash: hash_file('sha256', Storage::disk('local')->path($file)),
                updated_at: Carbon::parse(filemtime(Storage::disk('local')->path($file))),
            );
        }, $files);
    }
}
