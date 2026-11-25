<?php

namespace Tests\Feature\DeletesFamiliesTest;

use App\Contracts\DeletesFamilies;
use App\Models\Family;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function createFamily(): Family
{
    return Family::create(['name' => 'Test Family', 'invite_code' => (string) Str::uuid()]);
}

test('it soft deletes the family', function () {
    $family = createFamily();

    app(DeletesFamilies::class)->deleteFamily($family);

    $this->assertSoftDeleted('families', ['id' => $family->id]);
});
