<?php

use App\Contracts\ForcesUsersLogouts;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('it creates an active forced logout for the user', function () {
    $user = User::factory()->create();

    app(ForcesUsersLogouts::class)->forceLogout($user);

    expect($user->fresh()->hasPendingForcedLogout())->toBeTrue();
});

test('it persists the forced logout tied to the user', function () {
    $user = User::factory()->create();

    app(ForcesUsersLogouts::class)->forceLogout($user);

    $this->assertDatabaseHas('forced_logouts', ['user_id' => $user->id, 'is_active' => true]);
});

test('it does not affect other users', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    app(ForcesUsersLogouts::class)->forceLogout($user);

    expect($other->fresh()->hasPendingForcedLogout())->toBeFalse();
});
