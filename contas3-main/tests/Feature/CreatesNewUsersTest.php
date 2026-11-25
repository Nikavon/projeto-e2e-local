<?php

use App\Contracts\CreatesNewUsers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('it creates a user with a hashed password', function () {
    $user = app(CreatesNewUsers::class)->createUser([
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    expect($user)->toBeInstanceOf(User::class);
    $this->assertDatabaseHas('users', ['email' => 'john@example.com', 'name' => 'John Doe']);
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('it sets the user as admin when requested', function () {
    $user = app(CreatesNewUsers::class)->createUser([
        'name' => 'Jane Admin',
        'email' => 'jane@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'is_admin' => true,
    ]);

    expect($user->fresh()->is_admin)->toBeTrue();
});

test('it does not set the user as admin by default', function () {
    $user = app(CreatesNewUsers::class)->createUser([
        'name' => 'Regular User',
        'email' => 'regular@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    expect($user->fresh()->is_admin)->toBeFalse();
});

test('it throws a validation exception when the email is already taken', function () {
    User::factory()->create(['email' => 'duplicate@example.com']);

    $this->expectException(ValidationException::class);

    app(CreatesNewUsers::class)->createUser([
        'name' => 'Duplicate User',
        'email' => 'duplicate@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);
});

test('it throws a validation exception when the password confirmation does not match', function () {
    $this->expectException(ValidationException::class);

    app(CreatesNewUsers::class)->createUser([
        'name' => 'Mismatched Password',
        'email' => 'mismatched@example.com',
        'password' => 'password',
        'password_confirmation' => 'different-password',
    ]);
});
