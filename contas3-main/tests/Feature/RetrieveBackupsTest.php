<?php

namespace Tests\Feature\RetrieveBackupsTest;

use App\Contracts\RetrieveBackups;
use App\Models\Generics\File;
use Carbon\Carbon;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

function putBackup(string $name, string $contents): void
{
    Storage::disk('local')->put('backups/database/'.$name, $contents);
}

test('it finds a backup by name', function () {
    putBackup('backup-1.sql', 'contents-1');

    $file = app(RetrieveBackups::class)->findDatabaseBackupByName('backup-1.sql');

    expect($file)->toBeInstanceOf(File::class);
    expect($file->name)->toBe('backup-1.sql');
    expect($file->hash)->toBe(hash('sha256', 'contents-1'));
});

test('it throws an exception when the backup does not exist', function () {
    $this->expectException(Exception::class);

    app(RetrieveBackups::class)->findDatabaseBackupByName('missing-backup.sql');
});

test('it downloads an existing backup', function () {
    putBackup('backup-1.sql', 'contents-1');

    $file = app(RetrieveBackups::class)->findDatabaseBackupByName('backup-1.sql');
    $response = app(RetrieveBackups::class)->downloadBackup($file);

    expect($response)->not->toBeNull();
});

test('it throws an exception when downloading a missing backup', function () {
    $this->expectException(Exception::class);

    $file = new File(
        name: 'missing-backup.sql',
        path: Storage::disk('local')->path('backups/database/missing-backup.sql'),
        created_at: Carbon::now(),
        size: 0,
        hash: 'irrelevant',
    );

    app(RetrieveBackups::class)->downloadBackup($file);
});

test('it lists backups ordered by newest first', function () {
    putBackup('older.sql', 'older-contents');
    touch(Storage::disk('local')->path('backups/database/older.sql'), Carbon::now()->subMinutes(10)->timestamp);

    putBackup('newer.sql', 'newer-contents');
    touch(Storage::disk('local')->path('backups/database/newer.sql'), Carbon::now()->timestamp);

    $backups = app(RetrieveBackups::class)->listDatabaseBackups();

    expect($backups)->toHaveCount(2);
    $this->assertContainsOnlyInstancesOf(File::class, $backups);
    expect($backups[0]->name)->toBe('newer.sql');
    expect($backups[1]->name)->toBe('older.sql');
});
