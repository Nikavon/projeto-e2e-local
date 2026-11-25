<?php

use App\Models\User;

test('a user can sign in through the login page', function () {
    $user = User::factory()->create(['email' => 'maria@example.com']);

    $page = visit('/login');

    $page->type('email', 'maria@example.com')
        ->type('password', 'password')
        ->press('@login-button')
        ->assertPathIs('/home')
        ->assertNoJavaScriptErrors();

    $this->assertAuthenticatedAs($user);
});
