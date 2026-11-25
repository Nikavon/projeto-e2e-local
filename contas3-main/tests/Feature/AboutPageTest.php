<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the page renders the year topics for a regular user', function () {
    $user = User::factory()->create(['is_admin' => false]);
    $this->actingAs($user);

    $response = $this->get(route('about'));

    $response->assertOk();
    $response->assertSee('Year overview');
    $response->assertSee('Outcome by account and month');
});

test('the page renders the year aggregation topic for an admin', function () {
    $user = User::factory()->create(['is_admin' => true]);
    $this->actingAs($user);

    $response = $this->get(route('about'));

    $response->assertOk();
    $response->assertSee('Year-level aggregation');
});
