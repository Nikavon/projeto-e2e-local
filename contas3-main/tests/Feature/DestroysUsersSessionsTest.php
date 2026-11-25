<?php

namespace Tests\Feature\DestroysUsersSessionsTest;

use App\Contracts\DestroysUsersSessions;
use App\Models\Session;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function createSession(User $user): Session
{
    $session = new Session;
    $session->timestamps = false;
    $session->incrementing = false;
    $session->forceFill([
        'id' => Str::random(40),
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'PHPUnit',
        'payload' => base64_encode('data'),
        'last_activity' => now()->timestamp,
    ])->save();

    return $session;
}

test('it destroys all of the user sessions', function () {
    $user = User::factory()->create();
    createSession($user);
    createSession($user);

    app(DestroysUsersSessions::class)->destroyUserSession($user);

    expect(Session::where('user_id', $user->id)->count())->toEqual(0);
});

test('it does not destroy other users sessions', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    createSession($user);
    $other_session = createSession($other);

    app(DestroysUsersSessions::class)->destroyUserSession($user);

    $this->assertDatabaseHas('sessions', ['id' => $other_session->id]);
});
