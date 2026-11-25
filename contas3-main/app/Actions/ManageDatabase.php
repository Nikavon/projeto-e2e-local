<?php

declare(strict_types=1);

namespace App\Actions;

use App\Contracts\RetrieveDatabasesDatas;
use App\Models\Generics\File;
use Carbon\Carbon;
use Override;

class ManageDatabase implements RetrieveDatabasesDatas
{
    #[Override]
    public function getDatabaseFile(): File
    {
        $database_path = $this->getDatabasePath();

        return new File(
            name: basename($database_path),
            path: $database_path,
            created_at: Carbon::parse(filectime($database_path)),
            size: filesize($database_path),
            hash: hash_file('sha256', $database_path),
            updated_at: Carbon::parse(filemtime($database_path)),
        );
    }

    #[Override]
    public function getDatabasePath(): string
    {
        if (config('database.default') !== 'sqlite') {
            throw new \Exception('Only SQLite databases are supported.');
        }

        $database_path = config('database.connections.sqlite.database');

        if (! file_exists($database_path)) {
            throw new \Exception('Database file not found at '.$database_path);
        }

        return $database_path;
    }

    #[Override]
    public function getDatabaseHash(): string
    {
        $database_path = $this->getDatabasePath();

        return hash_file('sha256', $database_path);
    }
}
