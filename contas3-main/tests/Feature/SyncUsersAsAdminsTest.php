<?php

use App\Contracts\SyncUsersAsAdmins;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('it sets the user as admin', function () {
    $user = User::factory()->create(['is_admin' => false]);

    app(SyncUsersAsAdmins::class)->setAsAdmin($user);

    expect($user->fresh()->is_admin)->toBeTrue();
});

test('it revokes admin privileges', function () {
    $user = User::factory()->create(['is_admin' => true]);

    app(SyncUsersAsAdmins::class)->revokeAdmin($user);

    expect($user->fresh()->is_admin)->toBeFalse();
});
