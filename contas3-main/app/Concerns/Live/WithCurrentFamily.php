<?php

declare(strict_types=1);

namespace App\Concerns\Live;

use App\Models\Family;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;

trait WithCurrentFamily
{
    #[Session(key: 'current_family_id')]
    public $current_family_id;

    #[Computed(persist: true)]
    public function currentFamily(): ?Family
    {
        return ($this->current_family_id) ? Family::find($this->current_family_id) : null;
    }

    /**
     * Refresh the current family during the mount step. Maybe will be overriden by the
     * component that uses this trait, so remember to call $this->refreshCurrentFamily()
     * in the mount method of the component.
     */
    public function boot()
    {
        $this->refreshCurrentFamily();
    }

    #[On('update-current-family')]
    public function updateCurrentFamily(string|int $family_id): void
    {
        if (! auth()->user()->families->contains('id', $family_id)) {
            abort(403, 'Unauthorized action.');
        }

        $this->current_family_id = $family_id;

        unset($this->current_family);

        $this->dispatch('update-current-family.after', family_id: $family_id);
    }

    public function refreshCurrentFamily(bool $force = false): void
    {
        if ($this->current_family_id != null && ! $force) {
            return;
        }

        $family_id = auth()->user()->families->first()?->id;

        if ($family_id === null) {
            return;
        }

        $this->dispatch('update-current-family', family_id: $family_id);
    }
}
