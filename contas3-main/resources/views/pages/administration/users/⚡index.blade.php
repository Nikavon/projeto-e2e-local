<?php

use App\Concerns\Live\Properties\WithUsersProperty;
use App\Models\User;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Users')] class extends Component
{
    use WithUsersProperty;

    public function isCurrentUser(User $user): bool
    {
        return auth()->user()->is($user);
    }
};
?>

<main class="grid grid-cols-12 gap-4">
    <section class="col-span-12 relative h-32 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
        <div>
            <img src="{{ Vite::asset('resources/images/kelly-sikkema-Oz_J_FXKvIs-unsplash.jpg') }}" alt="A blank paper with pencils" class="absolute inset-0 size-full object-cover" />
            <!-- Photo by <a href="https://unsplash.com/@kellysikkema?utm_source=unsplash&utm_medium=referral&utm_content=creditCopyText">Kelly Sikkema</a> on <a href="https://unsplash.com/photos/white-printer-paper-beside-pens-Oz_J_FXKvIs?utm_source=unsplash&utm_medium=referral&utm_content=creditCopyText">Unsplash</a> -->
        </div>
        <div class="absolute inset-0 bg-linear-to-t from-white/80 to-transparent dark:from-neutral-900/80"></div>
        <flux:text class="absolute inset-x-0 bottom-0 p-4" size="xl">
            {{ __('Manage the :app users.', ['app' => config('app.name')]) }}
        </flux:text>
    </section>
    <flux:text class="col-span-12" size="lg" variant="strong">
        {{ __('All users') }}
    </flux:text>
    <section class="col-span-12 grid md:grid-cols-5 gap-2">
        @foreach ($this->users as $user)
        <div class="flex flex-col gap-2 min-h-32 rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800" wire:key="user-{{ $user->id }}">
            <div class="flex items-center gap-4">
                <flux:avatar size="lg" :initials="$user->initials()">
                    @if ($user->is_admin)
                    <x-slot:badge circle>
                        <flux:icon.key variant="micro" />
                    </x-slot:badge>
                    @endif
                </flux:avatar>
                <div>
                    <flux:heading size="lg">{{ $user->name }}</flux:heading>
                    <flux:text>{{ $user->email }}</flux:text>
                </div>
            </div>
            <div class="flex-1"></div>
            @if ($this->isCurrentUser($user))
            <flux:button size="sm" icon="lock-closed" disabled>
                {{ __('Current user') }}
            </flux:button>
            @else
            <flux:button size="sm" icon="pencil" :href="route('administration.users.edit', $user->id)" wire:navigate>
                {{ __('Edit') }}
            </flux:button>
            @endif
        </div>
        @endforeach
        <flux:button class="min-h-32 h-auto" icon:trailing="plus" :href="route('administration.users.add')" wire:navigate>
            {{ __('Add user') }}
        </flux:button>
    </section>
</main>