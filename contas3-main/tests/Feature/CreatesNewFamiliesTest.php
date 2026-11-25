<?php

use App\Contracts\CreatesNewFamilies;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('it creates a new family', function () {
    $invite_code = (string) Str::uuid();

    $family = app(CreatesNewFamilies::class)->createNewFamily([
        'name' => 'The Does',
        'invite_code' => $invite_code,
    ]);

    $this->assertDatabaseHas('families', [
        'id' => $family->id,
        'name' => 'The Does',
        'invite_code' => $invite_code,
    ]);
});

test('it fails validation when name is missing', function () {
    $this->expectException(ValidationException::class);

    app(CreatesNewFamilies::class)->createNewFamily([
        'invite_code' => (string) Str::uuid(),
    ]);
});

test('it fails validation when invite code is missing', function () {
    $this->expectException(ValidationException::class);

    app(CreatesNewFamilies::class)->createNewFamily([
        'name' => 'The Does',
    ]);
});
