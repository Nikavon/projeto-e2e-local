<?php

use App\Concerns\Live\Properties\WithAuthUserFamiliesProperty;
use App\Concerns\Live\WithCurrentFamily;
use Livewire\Component;

new class extends Component
{
    use WithAuthUserFamiliesProperty, WithCurrentFamily;
};
?>

<flux:dropdown position="bottom" align="end">
    <flux:profile :initials="$this->current_family?->initials()" :name="$this->current_family?->name" icon-trailing="chevron-down" />

    <flux:navmenu>
        @foreach ($this->families as $family)
        <flux:navmenu.item :value="$family->id" wire:click="$dispatch('update-current-family', { family_id: {{ $family->id }} })" :icon="($this->current_family?->id === $family->id) ? 'check' : null" :wire:key="$family->id">
            {{ $family->name }}
        </flux:navmenu.item>
        @endforeach
    </flux:navmenu>

</flux:dropdown>
