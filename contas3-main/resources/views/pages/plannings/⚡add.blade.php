<?php

use App\Concerns\Live\Properties\WithFlowTypesProperty;
use App\Concerns\Live\WithCurrentFamily;
use App\Concerns\PlannedTransactionValidationRules;
use App\Concerns\ScheduledTransactionsUtils;
use App\Contracts\CreatesNewPlannedTransactions;
use App\Enums\FlowTypes;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Add Planning')] class extends Component
{
    use WithCurrentFamily, WithFlowTypesProperty, ScheduledTransactionsUtils, PlannedTransactionValidationRules;

    #[Locked]
    public $family_id;

    public $signature;

    public $description;

    public $start_date;

    public $end_date;

    public $expected_amount;

    public $type;

    public function mount()
    {
        $this->family_id = $this->current_family->id;
        $this->start_date = now()->startOfMonth()->format('Y-m-d');
        $this->expected_amount = 1.00;
        $this->type = FlowTypes::OUTCOME->value;
    }

    public function save()
    {
        $this->expected_amount = floatval(str_replace(',', '', $this->expected_amount));
        $this->signature = $this->generateSignature();

        $this->validate($this->plannedTransactionRules());

        app(CreatesNewPlannedTransactions::class)->createPlannedTransaction([
            'family_id' => $this->family_id,
            'signature' => $this->signature,
            'description' => $this->description,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'expected_amount' => $this->expected_amount,
            'type' => $this->type,
        ]);

        $this->redirectRoute('home', navigate: true);
    }
};
?>

<main>
    <div class="relative mb-6 w-full">
        <div class="flex items-center gap-1">
            <flux:heading size="xl" level="1">{{ __('Add Planning') }}</flux:heading>
            <x-about.help topic="plannings" />
        </div>
        <flux:subheading size="lg" class="mb-6">{{ __('Enter the details of the budget you want to plan. It will not affect your monthly totals until you include it from the home page.') }}</flux:subheading>
        <flux:separator variant="subtle" />
    </div>
    <form class="space-y-6" wire:submit.prevent="save">
        <flux:field>
            <flux:label badge="required">{{ __('Description') }}</flux:label>
            <flux:input wire:model="description" />
            <flux:error name="description" />
        </flux:field>
        <flux:field>
            <flux:label badge="required">{{ __('Start Date') }}</flux:label>
            <flux:input wire:model="start_date" type="date" />
            <flux:error name="start_date" />
            <flux:description>{{ __('Only the month and year are important.') }}</flux:description>
        </flux:field>
        <flux:field>
            <flux:label>{{ __('End Date') }}</flux:label>
            <flux:input wire:model="end_date" type="date" clearable />
            <flux:error name="end_date" />
            <flux:description>{{ __('Only the month and year are important. Leave blank if it never ends.') }}</flux:description>
        </flux:field>
        <flux:field>
            <flux:label badge="required">{{ __('Expected Amount') }}</flux:label>
            <flux:input.group>
                <flux:input.group.prefix>{{ __('R$') }}</flux:input.group.prefix>
                <flux:input mask:dynamic="$money($input)" placeholder="{{ __('e.g. 50.00') }}"
                    wire:model="expected_amount" />
            </flux:input.group>
            <flux:error name="expected_amount" />
        </flux:field>
        <flux:radio.group class="flex-col md:flex-row h-full md:h-10 gap-2 md:gap-0" wire:model="type" label="{{ __('Type') }}" variant="segmented">
            @foreach($this->flow_types as $type)
            <flux:radio value="{{ $type->value }}">
                {{ __("flow_types.$type->value") }}
            </flux:radio>
            @endforeach
        </flux:radio.group>
        <flux:button class="mt-4" icon:trailing="check" type="submit">
            {{ __('Add Planning') }}
        </flux:button>
    </form>
</main>
