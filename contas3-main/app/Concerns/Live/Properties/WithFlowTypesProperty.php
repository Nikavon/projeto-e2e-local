<?php

declare(strict_types=1);

namespace App\Concerns\Live\Properties;

use App\Enums\FlowTypes;
use Livewire\Attributes\Computed;

trait WithFlowTypesProperty
{
    #[Computed(cache: true, key: 'flow-types')]
    public function flowTypes()
    {
        return FlowTypes::cases();
    }
}
