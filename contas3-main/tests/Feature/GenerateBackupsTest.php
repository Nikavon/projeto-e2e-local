<?php

use App\Contracts\GenerateBackups;
use App\Models\Generics\File;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');

    $this->fake_database_path = tempnam(sys_get_temp_dir(), 'test_db_').'.sqlite';
    file_put_contents($this->fake_database_path, 'fake sqlite content for hashing');
    config(['database.connections.sqlite.database' => $this->fake_database_path]);
});

afterEach(function () {
    if (file_exists($this->fake_database_path)) {
        unlink($this->fake_database_path);
    }

});

test('it generates a backup file matching the database contents', function () {
    $file = app(GenerateBackups::class)->generateDatabaseBackup();

    expect($file)->toBeInstanceOf(File::class);

    $stored_files = Storage::disk('local')->files('backups/database');
    expect($stored_files)->toHaveCount(1);
    expect($file->name)->toBe(basename($stored_files[0]));
    expect($file->hash)->toBe(hash('sha256', 'fake sqlite content for hashing'));
    expect($file->size)->toEqual(strlen('fake sqlite content for hashing'));
});
