<?php

use App\Concerns\Live\Properties\WithCurrentFamilyAccountsProperty;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Accounts')] class extends Component
{
    use WithCurrentFamilyAccountsProperty;
};
?>

<main class="grid grid-cols-12 gap-4">
    <div class="col-span-12 flex items-center gap-1">
        <flux:text size="lg" variant="strong">
            {{ __('Your Accounts') }}
        </flux:text>
        <x-about.help topic="accounts" />
    </div>
    <section class="col-span-12 grid md:grid-cols-3 gap-2">
        @foreach($this->accounts as $account)
        <div class="flex flex-col justify-start min-h-32 rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800" wire:key="account-{{ $account->id }}">
            <div class="flex items-center gap-2">
                <flux:heading class="flex-none" variant="strong">
                    {{ $account->name }}
                </flux:heading>
                <div class="flex-1"></div>
                <flux:button class="flex-none" size="sm" :href="route('accounts.edit', ['id' => $account->id])" wire:navigate>
                    <flux:icon.pencil variant="micro" />
                </flux:button>
            </div>
            <flux:text class="mt-2">
                {{ $account->description ?? '' }}
            </flux:text>
            <div class="flex-1"></div>
            <div class="flex items-center gap-2">
                <flux:badge class="self-start mt-4">
                    {{ __("banks.{$account->bank->value}") }}
                </flux:badge>
                <flux:badge class="self-start mt-4">
                    {{ __("account_types.{$account->type->value}") }}
                </flux:badge>
            </div>
        </div>
        @endforeach
        <flux:button class="min-h-32 h-auto" icon:trailing="plus" :href="route('accounts.add')" wire:navigate>
            {{ __('Add Account') }}
        </flux:button>
    </section>
</main>
