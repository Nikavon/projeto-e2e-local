<?php

namespace App\Console\Commands;

use App\Contracts\DestroysUsersSessions;
use App\Contracts\ForcesUsersLogouts;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\form;
use function Laravel\Prompts\info;

#[Signature('app:clear-user-session')]
#[Description('Clear the user\'s sessions destroying the user\'s sessions and forcing the user to log out.')]
class ClearUserSession extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $response = form()
            ->select('Which user do you want to clear sessions for?', name: 'user_id', options: User::pluck('name', 'id')->toArray())
            ->submit();

        $user = User::findOrFail($response['user_id']);

        app(DestroysUsersSessions::class)->destroyUserSession($user);
        app(ForcesUsersLogouts::class)->forceLogout($user);

        info("All sessions for user {$user->name} have been destroyed and the user has been forced to log out.");
    }
}
