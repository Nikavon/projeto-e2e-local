<?php

namespace App\Console\Commands;

use App\Contracts\CreatesNewFamilies;
use App\Contracts\VinculateUsersToFamilies;
use App\Models\Family;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;

use function Laravel\Prompts\form;
use function Laravel\Prompts\info;

#[Signature('app:register-user')]
#[Description('Registers a new user')]
class RegisterUser extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $responses = form()
            ->text('What is the user\'s name?', name: 'name')
            ->text('What is the user\'s email?', name: 'email')
            ->password('What is the user\'s password?', name: 'password')
            ->password('Confirm the user\'s password?', name: 'password_confirmation')
            ->select('Which family does the user belong to?', name: 'family_id', options: Family::pluck('name', 'id')->toArray())
            ->submit();

        $user = app(CreatesNewUsers::class)->create($responses);

        $family = app(CreatesNewFamilies::class)->createNewFamily([
            'name' => Str::of($responses['name'])->explode(' ')->first().'\'s Family',
            'invite_code' => short_sha256(),
        ]);

        app(VinculateUsersToFamilies::class)->attachUserToFamily($user, $family);

        info("User {$user->name} created with ID {$user->id}");
    }
}
