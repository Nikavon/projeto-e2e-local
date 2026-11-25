<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

use function Laravel\Prompts\form;
use function Laravel\Prompts\info;

#[Signature('app:reset-user-password')]
#[Description('Lists the users and sets a new password for the selected one.')]
class ResetUserPassword extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $responses = form()
            ->select('Which user do you want to set a new password for?', name: 'user_id', options: User::pluck('name', 'id')->toArray())
            ->password('What is the new password?', name: 'password')
            ->password('Confirm the new password?', name: 'password_confirmation')
            ->submit();

        $user = User::findOrFail($responses['user_id']);

        app(ResetsUserPasswords::class)->reset($user, $responses);

        info("Password for user {$user->name} has been updated.");
    }
}
