<?php

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Contracts\CreatesNewFamilies;
use App\Contracts\VinculateUsersToFamilies;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Add User')] class extends Component
{
    use PasswordValidationRules, ProfileValidationRules;

    public $name;

    public $email;

    public $password;

    public $password_confirmation;

    public $is_admin;

    public function save()
    {
        $this->validate([
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ]);

        $user = app(CreatesNewUsers::class)->create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'password_confirmation' => $this->password_confirmation,
            'is_admin' => $this->is_admin ?? false,
        ]);

        $family = app(CreatesNewFamilies::class)->createNewFamily([
            'name' => Str::of($this->name)->explode(' ')->first() . '\'s Family',
            'invite_code' => short_sha256(),
        ]);

        app(VinculateUsersToFamilies::class)->attachUserToFamily($user, $family);

        $this->redirectRoute('administration.users', navigate: true);
    }
};
?>

<main>
    <div class="relative mb-6 w-full">
        <flux:heading size="xl" level="1">{{ __('Add Family') }}</flux:heading>
        <flux:subheading size="lg" class="mb-6">{{ __('Enter the details of the family you want to create.') }}</flux:subheading>
        <flux:separator variant="subtle" />
    </div>
    <form class="space-y-6" wire:submit.prevent="save">
        <flux:field>
            <flux:label badge="required">{{ __('Name') }}</flux:label>
            <flux:input wire:model="name" type="text" />
            <flux:error name="name" />
        </flux:field>
        <flux:field>
            <flux:label badge="required">{{ __('Email') }}</flux:label>
            <flux:input wire:model="email" type="email" />
            <flux:error name="email" />
        </flux:field>
        <flux:field>
            <flux:label badge="required">{{ __('Password') }}</flux:label>
            <flux:input wire:model="password" type="password" />
            <flux:error name="password" />
        </flux:field>
        <flux:field>
            <flux:label badge="required">{{ __('Confirm Password') }}</flux:label>
            <flux:input wire:model="password_confirmation" type="password" />
            <flux:error name="password_confirmation" />
        </flux:field>
        <flux:field>
            <flux:label>{{ __('Is Admin') }}</flux:label>
            <flux:switch wire:model.live="is_admin" />
            <flux:error name="is_admin" />
        </flux:field>
        <flux:button class="mt-4" icon:trailing="check" type="submit">
            {{ __('Add User') }}
        </flux:button>
    </form>
</main>