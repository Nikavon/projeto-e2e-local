<?php

use App\Contracts\DeletesUsers;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('it soft deletes the user', function () {
    $user = User::factory()->create();

    app(DeletesUsers::class)->deleteUser($user);

    expect($user->fresh()->trashed())->toBeTrue();
});

test('it does not delete other users', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    app(DeletesUsers::class)->deleteUser($user);

    expect($other->fresh()->trashed())->toBeFalse();
});
