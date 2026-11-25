<?php

use App\Concerns\Live\Properties\WithAuthUserFamiliesProperty;
use App\Concerns\Live\WithCurrentFamily;
use App\Concerns\FamilyValidationRules;
use App\Contracts\JoinsFamilies;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Families')] class extends Component
{
    use WithAuthUserFamiliesProperty, WithCurrentFamily, FamilyValidationRules;

    public $invite_code;

    public function joinFamily()
    {
        $this->validate([
            'invite_code' => $this->inviteCodeRules(),
        ]);

        try {
            app(JoinsFamilies::class)->joinFamilyByInviteCode(auth()->user(), $this->invite_code);
        }
        catch (Exception $e)
        {
            $this->addError('invite_code', __('Invite code is invalid, does not exist or you are already a member of this family.'));
            return;
        }

        $this->refresh();
    }
};
?>

<main class="grid grid-cols-12 gap-4">
    <div class="col-span-12 flex items-center gap-1">
        <flux:text size="lg" variant="strong">
            {{ __('Your Families') }}
        </flux:text>
        <x-about.help topic="families" />
    </div>
    <section class="col-span-12 grid md:grid-cols-4 gap-2">
        @foreach($this->families as $family)
        <div class="flex flex-col justify-start min-h-32 rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800" wire:key="family-{{ $family->id }}">
            <div class="flex items-center gap-2">
                <flux:heading class="flex-none" variant="strong">
                    {{ $family->name }}
                </flux:heading>
                <div class="flex-1"></div>
                @if ($this->current_family?->id === $family->id)
                <flux:badge>
                    {{ __('Current') }}
                </flux:badge>
                @endif
            </div>
            <div class="flex-1"></div>
            <div class="flex items-center gap-2">
                <flux:button class="flex-1" size="sm" wire:click="$dispatch('update-current-family', { family_id: {{ $family->id }} })" :disabled="$this->current_family?->id === $family->id">
                    {{ __('Select') }}
                </flux:button>
                <flux:button class="flex-1" size="sm" :href="route('families.edit', ['id' => $family->id])" wire:navigate>
                    {{ __('Edit') }}
                </flux:button>
                <x-family.invite-code-modal.trigger class="flex-1" name="{{ 'invite-code-' . $family->id }}" wire:key="invite-code-trigger-{{ $family->id }}" />
                <x-family.invite-code-modal class="md:w-96" name="{{ 'invite-code-' . $family->id }}" invite_code="{{ $family->invite_code }}" wire:key="invite-code-modal-{{ $family->id }}" />
            </div>
        </div>
        @endforeach
        <flux:button class="min-h-32 h-auto" icon:trailing="plus" :href="route('families.add')" wire:navigate>
            {{ __('Add Family') }}
        </flux:button>
        <flux:modal.trigger name="enter-invite-code">
            <flux:button class="min-h-32 h-auto" icon:trailing="arrow-right-circle">
                {{ __('Enter Invite Code') }}
            </flux:button>
        </flux:modal.trigger>
        <flux:modal class="md:w-96" name="enter-invite-code">
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Enter Invite Code') }}</flux:heading>
                    <flux:text class="mt-2">
                        {{ __('Enter the invite code you received to join a family.') }}
                    </flux:text>
                </div>
                <form wire:submit.prevent="joinFamily">
                    <flux:field>
                        <flux:label for="invite_code" class="mb-2">{{ __('Invite Code') }}</flux:label>
                        <flux:input id="invite_code" type="text" wire:model="invite_code" />
                        <flux:error name="invite_code" />
                    </flux:field>
                    <div class="mt-4 flex justify-end gap-2">
                        <flux:button type="submit">
                            {{ __('Join Family') }}
                        </flux:button>
                    </div>
                </form>
            </div>
        </flux:modal>
    </section>
</main>
