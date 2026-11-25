<?php

namespace Tests\Feature\JoinsFamiliesTest;

use App\Contracts\JoinsFamilies;
use App\Models\Family;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function createFamily(): Family
{
    return Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
}

test('it can be resolved from the container', function () {
    expect(app(JoinsFamilies::class))->toBeInstanceOf(JoinsFamilies::class);
});

test('it attaches the user to the family and returns it', function () {
    $family = createFamily();
    $user = User::factory()->create();

    $result = app(JoinsFamilies::class)->joinFamilyByInviteCode($user, $family->invite_code);

    expect($result->id)->toEqual($family->id);
    $this->assertDatabaseHas('family_user', [
        'family_id' => $family->id,
        'user_id' => $user->id,
    ]);
});

test('it throws when invite code is unknown', function () {
    $user = User::factory()->create();

    $this->expectException(ModelNotFoundException::class);

    app(JoinsFamilies::class)->joinFamilyByInviteCode($user, 'unknown-invite-code');
});
