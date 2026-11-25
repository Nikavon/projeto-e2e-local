<?php

use App\Contracts\RetrieveDatabasesDatas;
use App\Models\Generics\File;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->original_default_connection = config('database.default');

    $this->fake_database_path = tempnam(sys_get_temp_dir(), 'test_db_').'.sqlite';
    file_put_contents($this->fake_database_path, 'fake sqlite content for hashing');
    config(['database.connections.sqlite.database' => $this->fake_database_path]);
});

afterEach(function () {
    config(['database.default' => $this->original_default_connection]);

    if (file_exists($this->fake_database_path)) {
        unlink($this->fake_database_path);
    }

});

test('it returns the configured sqlite database path', function () {
    $path = app(RetrieveDatabasesDatas::class)->getDatabasePath();

    expect($path)->toBe($this->fake_database_path);
});

test('it returns a file object matching the database on disk', function () {
    $file = app(RetrieveDatabasesDatas::class)->getDatabaseFile();

    expect($file)->toBeInstanceOf(File::class);
    expect($file->name)->toBe(basename($this->fake_database_path));
    expect($file->path)->toBe($this->fake_database_path);
    expect($file->hash)->toBe(hash_file('sha256', $this->fake_database_path));
    expect($file->size)->toEqual(filesize($this->fake_database_path));
});

test('it returns a hash matching the database contents', function () {
    $hash = app(RetrieveDatabasesDatas::class)->getDatabaseHash();

    expect($hash)->toBe(hash_file('sha256', $this->fake_database_path));
});

test('it throws an exception when the default connection is not sqlite', function () {
    config(['database.default' => 'mysql']);

    $this->expectException(Exception::class);

    app(RetrieveDatabasesDatas::class)->getDatabasePath();
});

test('it throws an exception when the sqlite file does not exist on disk', function () {
    config(['database.connections.sqlite.database' => sys_get_temp_dir().'/does-not-exist-'.uniqid().'.sqlite']);

    $this->expectException(Exception::class);

    app(RetrieveDatabasesDatas::class)->getDatabasePath();
});
