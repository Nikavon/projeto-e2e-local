<?php

namespace Tests\Feature\GetsFamilyMembersTest;

use App\Contracts\GetsFamilyMembers;
use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function createFamily(): Family
{
    return Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
}

test('it returns the attached family members', function () {
    $family = createFamily();
    $user_one = User::factory()->create();
    $user_two = User::factory()->create();
    $family->users()->attach([$user_one->id, $user_two->id]);

    $members = app(GetsFamilyMembers::class)->getFamilyMembers($family);

    expect($members)->toHaveCount(2);
    expect($members->pluck('id')->contains($user_one->id))->toBeTrue();
    expect($members->pluck('id')->contains($user_two->id))->toBeTrue();
});

test('it returns an empty collection when no members', function () {
    $family = createFamily();

    $members = app(GetsFamilyMembers::class)->getFamilyMembers($family);

    expect($members)->toHaveCount(0);
});
