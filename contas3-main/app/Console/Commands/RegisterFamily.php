<?php

namespace App\Console\Commands;

use App\Contracts\CreatesNewFamilies;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\form;
use function Laravel\Prompts\info;

#[Signature('app:register-family')]
#[Description('Registers a new family')]
class RegisterFamily extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $responses = form()
            ->text('What is the family\'s name?', name: 'name')
            ->submit();

        $responses['invite_code'] = short_sha256();

        $family = app(CreatesNewFamilies::class)->createNewFamily($responses);

        info("Family {$family->name} created with ID {$family->id}");
    }
}
