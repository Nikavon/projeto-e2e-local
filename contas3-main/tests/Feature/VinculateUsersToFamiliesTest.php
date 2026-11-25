<?php

namespace Tests\Feature\VinculateUsersToFamiliesTest;

use App\Contracts\VinculateUsersToFamilies;
use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function createFamily(): Family
{
    return Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
}

test('it attaches a user to a family', function () {
    $family = createFamily();
    $user = User::factory()->create();

    app(VinculateUsersToFamilies::class)->attachUserToFamily($user, $family);

    $this->assertDatabaseHas('family_user', [
        'family_id' => $family->id,
        'user_id' => $user->id,
    ]);
});

test('it detaches a user from a family', function () {
    $family = createFamily();
    $user = User::factory()->create();
    $family->users()->attach($user->id);

    app(VinculateUsersToFamilies::class)->detachUserFromFamily($user, $family);

    $this->assertDatabaseMissing('family_user', [
        'family_id' => $family->id,
        'user_id' => $user->id,
    ]);
});
