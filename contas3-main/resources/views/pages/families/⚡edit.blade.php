<?php

use App\Concerns\FamilyValidationRules;
use App\Contracts\EditsFamilies;
use App\Contracts\GetsFamilyMembers;
use App\Models\Family;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new #[Computed('Edit Family')] class extends Component
{
    use FamilyValidationRules;

    #[Locked]
    public $id;

    #[Locked]
    public $invite_code;

    public $name;

    public function mount($id)
    {
        $family = auth()->user()->families()->find($id);

        if ($family === null) {
            abort(404);
        }

        $this->id = $id;
        $this->invite_code = $family->invite_code;
        $this->name = $family->name;
    }

    #[Computed]
    public function familyMembers()
    {
        return app(GetsFamilyMembers::class)->getFamilyMembers(Family::find($this->id));
    }

    public function save()
    {
        $this->validate($this->familyRules());

        app(EditsFamilies::class)->editFamily([
            'id' => $this->id,
            'name' => $this->name,
            'invite_code' => $this->invite_code,
        ]);

        $this->redirectRoute('families', navigate: true);
    }

    public function deleteFamily()
    {
        app(DeletesFamilies::class)->deleteFamily($this->id);

        $this->redirectRoute('families', navigate: true);
    }
};
?>

<main>
    <div class="relative mb-6 w-full">
        <div class="flex items-center gap-1">
            <flux:heading size="xl" level="1">{{ __('Edit Family') }}</flux:heading>
            <x-about.help topic="families" />
        </div>
        <flux:subheading size="lg" class="mb-6">{{ __('Enter the details of the family you want to edit.') }}</flux:subheading>
        <flux:separator variant="subtle" />
    </div>
    <form class="space-y-6 mb-6 w-full" wire:submit.prevent="save">
        <flux:field>
            <flux:label for="name" class="mb-2">{{ __('Family Name') }}</flux:label>
            <flux:input id="name" type="text" wire:model="name" />
            <flux:error name="name" />
        </flux:field>
        <flux:button class="mt-4" icon:trailing="check" type="submit">
            {{ __('Save Family') }}
        </flux:button>
    </form>
    <section class="relative mb-6 w-full">
        <flux:separator variant="subtle" />
        <div class="flex mt-6">
            <div>
                <flux:subheading size="lg">{{ __('Family Members') }}</flux:subheading>
                <flux:text class="mb-4">
                    {{ __('Below is a list of all members associated with this family.') }}
                </flux:text>
            </div>
            <div class="flex-1"></div>
            <x-family.invite-code-modal.trigger name="invite-code" />
            <x-family.invite-code-modal class="md:w-96" name="invite-code" invite_code="{{ $invite_code }}" />
        </div>
        <div class="grid grid-cols-1 gap-2">
            @foreach($this->family_members as $user)
            <div class="flex items-center gap-2 rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800" wire:key="family-member-{{ $user->id }}">
                <flux:avatar :name="$user->name" :initials="$user->initials()" />
                <div class="grid flex-1 text-start text-sm leading-tight">
                    <div class="flex items-center gap-2">
                        <flux:heading class="truncate">{{ $user->name }}</flux:heading>
                        @if(auth()->user()->id === $user->id)
                        <flux:badge size="sm" variant="subtle">{{ __('You') }}</flux:badge>
                        @endif
                    </div>
                    <flux:text class="truncate">{{ $user->email }}</flux:text>
                </div>
            </div>
            @endforeach
        </div>
    </section>
    <section class="relative mb-6 w-full">
        <flux:separator variant="subtle" />
        <flux:subheading size="lg" class="mt-6">{{ __('Delete Family') }}</flux:subheading>
        <flux:text class="mb-4">
            {{ __('Deleting a family will remove all associated accounts and cannot be undone. Please proceed with caution.') }}
        </flux:text>
        <flux:modal.trigger name="delete-family">
            <flux:button variant="danger" icon:trailing="trash">
                {{ __('Delete') }}
            </flux:button>
        </flux:modal.trigger>
        <flux:modal name="delete-family" class="md:w-96">
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Delete Family') }}</flux:heading>
                    <flux:text class="mt-2">{{ __('Are you sure you want to delete this family? This action cannot be undone.') }}</flux:text>
                </div>
                <flux:button variant="danger" icon:trailing="trash" wire:click="deleteFamily">
                    {{ __('Yes, delete this family') }}
                </flux:button>
            </div>
        </flux:modal>
    </section>
</main>
