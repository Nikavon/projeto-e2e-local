<?php

declare(strict_types=1);

namespace App\Concerns\Live\Properties;

use Livewire\Attributes\Computed;

trait WithAuthUserFamiliesProperty
{
    #[Computed(persist: true)]
    public function families()
    {
        return auth()->user()->families;
    }
}
