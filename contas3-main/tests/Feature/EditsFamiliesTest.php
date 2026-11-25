<?php

namespace Tests\Feature\EditsFamiliesTest;

use App\Contracts\EditsFamilies;
use App\Models\Family;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function createFamily(): Family
{
    return Family::create(['name' => 'Old Name', 'invite_code' => (string) Str::uuid()]);
}

test('it updates the family fields', function () {
    $family = createFamily();
    $new_invite_code = (string) Str::uuid();

    $updated = app(EditsFamilies::class)->editFamily([
        'id' => $family->id,
        'name' => 'New Name',
        'invite_code' => $new_invite_code,
    ]);

    expect($updated->name)->toEqual('New Name');
    expect($updated->invite_code)->toEqual($new_invite_code);
    $this->assertDatabaseHas('families', [
        'id' => $family->id,
        'name' => 'New Name',
        'invite_code' => $new_invite_code,
    ]);
});

test('it throws when family does not exist', function () {
    $this->expectException(ModelNotFoundException::class);

    app(EditsFamilies::class)->editFamily([
        'id' => 999999,
        'name' => 'New Name',
        'invite_code' => (string) Str::uuid(),
    ]);
});

test('it fails validation when name is missing', function () {
    $family = createFamily();

    $this->expectException(ValidationException::class);

    app(EditsFamilies::class)->editFamily([
        'id' => $family->id,
        'invite_code' => (string) Str::uuid(),
    ]);
});
