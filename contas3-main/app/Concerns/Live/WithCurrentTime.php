<?php

declare(strict_types=1);

namespace App\Concerns\Live;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;

trait WithCurrentTime
{
    #[Session(key: 'current_time_as_string')]
    public $current_time_as_string;

    #[Computed(persist: true)]
    public function currentTime(): CarbonInterface
    {
        return Carbon::parse($this->current_time_as_string);
    }

    /**
     *  Refresh the current time during the mount step. Maybe will be overriden by the
     *  component that uses this trait, so remember to call $this->refreshCurrentTime()
     *  in the mount method of the component.
     */
    public function boot()
    {
        $this->refreshCurrentTime();
    }

    public function refreshCurrentTime(bool $force = false): void
    {
        if ($this->current_time_as_string != null && ! $force) {
            return;
        }

        $this->dispatch('refresh-current-time', current_time_as_string: now()->format('Y-m-d'));
    }

    public function incrementMonth()
    {
        $this->dispatch('refresh-current-time', current_time_as_string: $this->current_time->addMonth()->format('Y-m-d'));
    }

    public function decrementMonth()
    {
        $this->dispatch('refresh-current-time', current_time_as_string: $this->current_time->subMonth()->format('Y-m-d'));
    }

    public function incrementYear()
    {
        // *NoOverflow keeps Feb 29th from silently jumping into March on a non-leap year.
        $this->dispatch('refresh-current-time', current_time_as_string: $this->current_time->addYearNoOverflow()->format('Y-m-d'));
    }

    public function decrementYear()
    {
        $this->dispatch('refresh-current-time', current_time_as_string: $this->current_time->subYearNoOverflow()->format('Y-m-d'));
    }

    #[On('refresh-current-time')]
    public function setCurrentTime(string $current_time_as_string)
    {
        $this->current_time_as_string = $current_time_as_string;
        unset($this->current_time);

        $this->dispatch('refresh-current-time.after', current_time_as_string: $current_time_as_string);
    }
}
