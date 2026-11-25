<?php

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Contracts\DeletesUsers;
use App\Contracts\EditsUsers;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use LiveWire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Edit User')] class extends Component
{
    use PasswordValidationRules, ProfileValidationRules;

    #[Locked]
    public $id;

    public $name;

    #[Locked]
    public $original_email;

    public $email;

    public $password = '';

    public $password_confirmation = '';

    public $is_admin;

    public function mount(string $id)
    {
        $user = User::findOrFail($id);
        
        $this->id = $id;
        $this->name = $user->name;
        $this->original_email = $user->email;
        $this->email = $user->email;
        $this->is_admin = $user->is_admin;
    }

    public function save()
    {
        $this->validate([
            ...$this->profileRules(),
            'email' => ($this->original_email !== $this->email) ? $this->emailRules() : ['required', 'string', 'email', 'max:255'],
            'password' => (!empty($this->password) ? $this->passwordRules() : ['nullable', 'string']),
        ]);

        app(EditsUsers::class)->editUser([
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'password' => (!empty($this->password)) ? Hash::make($this->password) : null,
            'password_confirmation' => (!empty($this->password_confirmation)) ? Hash::make($this->password_confirmation) : null,
            'is_admin' => $this->is_admin,
        ]);

        $this->redirectRoute('administration.users', navigate: true);
    }

    public function delete()
    {
        $user = User::findOrFail($this->id);

        app(DeletesUsers::class)->deleteUser($user);

        $this->redirectRoute('administration.users', navigate: true);
    }
};
?>

<main>
    <div class="relative mb-6 w-full">
        <flux:heading size="xl" level="1">{{ __('Edit User') }}</flux:heading>
        <flux:subheading size="lg" class="mb-6">{{ __('Update the details of the user.') }}</flux:subheading>
        <flux:separator variant="subtle" />
    </div>
    <div class="relatiive mb-6 w-full">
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
                <flux:label>{{ __('Password') }}</flux:label>
                <flux:description>{{ __('Leave blank to keep the current password.') }}</flux:description>
                <flux:input wire:model.live="password" type="password" />
                <flux:error name="password" />
            </flux:field>
            <flux:field wire:show="password" x-transition.duration.500ms>
                <flux:label>{{ __('Confirm Password') }}</flux:label>
                <flux:input wire:model="password_confirmation" type="password" />
                <flux:error name="password_confirmation" />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Is Admin') }}</flux:label>
                <flux:switch wire:model.live="is_admin" />
                <flux:error name="is_admin" />
            </flux:field>
            <flux:button class="mt-2" icon:trailing="check" type="submit">
                {{ __('Save User') }}
            </flux:button>
        </form>
    </div>
    <section class="relative mb-6 w-full">
        <flux:separator variant="subtle" />
        <div class="space-y-6 mt-5">
            <flux:heading class="mb-2" size="lg">{{ __('Delete User') }}</flux:heading>
            <flux:text>{{ __('Are you sure you want to delete this user? This action cannot be undone.') }}</flux:text>
            <flux:button variant="danger" icon:trailing="trash" wire:click="delete">
                {{ __('Yes, delete this user') }}
            </flux:button>
        </div>
    </section>
</main>