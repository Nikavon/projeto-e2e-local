<?php

use App\Contracts\EditsUsers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('it updates the name and keeps the same email', function () {
    $user = User::factory()->create(['email' => 'stays@example.com']);

    $result = app(EditsUsers::class)->editUser([
        'id' => $user->id,
        'name' => 'Updated Name',
        'email' => 'stays@example.com',
        'is_admin' => false,
        'password' => null,
    ]);

    expect($result->name)->toEqual('Updated Name');
    expect($result->fresh()->email)->toEqual('stays@example.com');
});

test('it sets the user as admin', function () {
    $user = User::factory()->create(['is_admin' => false]);

    app(EditsUsers::class)->editUser([
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'is_admin' => true,
        'password' => null,
    ]);

    expect($user->fresh()->is_admin)->toBeTrue();
});

test('it revokes admin privileges', function () {
    $user = User::factory()->create(['is_admin' => true]);

    app(EditsUsers::class)->editUser([
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'is_admin' => false,
        'password' => null,
    ]);

    expect($user->fresh()->is_admin)->toBeFalse();
});

test('it changes the password when provided', function () {
    $user = User::factory()->create();
    $original_password = $user->password;

    app(EditsUsers::class)->editUser([
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'is_admin' => false,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ]);

    $this->assertNotEquals($original_password, $user->fresh()->password);
    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
});

test('it leaves the password unchanged when not provided', function () {
    $user = User::factory()->create();
    $original_password = $user->password;

    app(EditsUsers::class)->editUser([
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'is_admin' => false,
        'password' => null,
    ]);

    expect($user->fresh()->password)->toEqual($original_password);
});

test('it throws a validation exception when the email is already used by another user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create(['email' => 'taken@example.com']);

    $this->expectException(ValidationException::class);

    app(EditsUsers::class)->editUser([
        'id' => $user->id,
        'name' => $user->name,
        'email' => 'taken@example.com',
        'is_admin' => false,
        'password' => null,
    ]);
});

test('it throws a validation exception when the user id does not exist', function () {
    $this->expectException(ValidationException::class);

    app(EditsUsers::class)->editUser([
        'id' => 999999,
        'name' => 'Ghost',
        'email' => 'ghost@example.com',
        'is_admin' => false,
        'password' => null,
    ]);
});
