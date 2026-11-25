<?php

use App\Concerns\FamilyValidationRules;
use App\Contracts\CreatesNewFamilies;
use App\Contracts\VinculateUsersToFamilies;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Add Family')] class extends Component
{
    use FamilyValidationRules;

    public $name;

    public function save()
    {
        $this->validate($this->familyRules());

        $family = app(CreatesNewFamilies::class)->createNewFamily([
            'name' => $this->name,
        ]);

        app(VinculateUsersToFamilies::class)->attachUserToFamily(auth()->user(), $family);

        $this->redirectRoute('families', navigate: true);
    }
};
?>

<main>
    <div class="relative mb-6 w-full">
        <div class="flex items-center gap-1">
            <flux:heading size="xl" level="1">{{ __('Add Family') }}</flux:heading>
            <x-about.help topic="families" />
        </div>
        <flux:subheading size="lg" class="mb-6">{{ __('Enter the details of the family you want to create.') }}</flux:subheading>
        <flux:separator variant="subtle" />
    </div>
    <form class="space-y-6 mb-6 w-full" wire:submit.prevent="save">
        <flux:field>
            <flux:label for="name" class="mb-2">{{ __('Family Name') }}</flux:label>
            <flux:input id="name" type="text" wire:model="name" />
            <flux:error name="name" />
        </flux:field>
        <flux:button class="mt-4" icon:trailing="check" type="submit">
            {{ __('Create Family') }}
        </flux:button>
    </form>
</main>
