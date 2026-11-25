<?php

use App\Concerns\Live\Properties\WithTransactionTypesProperty;
use App\Concerns\Live\WithCurrentFamily;
use App\Concerns\ScheduledTransactionsUtils;
use App\Concerns\ScheduledTransactionValidationRules;
use App\Contracts\CreatesNewScheduledTransactions;
use App\Enums\TransactionTypes;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Add Scheduler')] class extends Component
{
    use WithCurrentFamily, WithTransactionTypesProperty, ScheduledTransactionsUtils, ScheduledTransactionValidationRules;

    #[Locked]
    public $family_id;

    public $signature;

    public $description;

    public $start_date;

    public $end_date;

    public $expected_date;

    public $expected_amount;

    public $type;

    public function mount()
    {
        $this->family_id = $this->current_family->id;
        $this->start_date = now()->startOfMonth()->format('Y-m-d');
        $this->expected_date = now()->format('Y-m-d');
        $this->expected_amount = 1.00;
        $this->type = TransactionTypes::PIX_RECEIVED->value;
    }

    public function save()
    {
        $this->expected_amount = floatval(str_replace(',', '', $this->expected_amount));
        $this->signature = $this->generateSignature();

        $this->validate($this->scheduledTransactionRules());

        app(CreatesNewScheduledTransactions::class)->createScheduledTransaction([
            'family_id' => $this->family_id,
            'signature' => $this->signature,
            'description' => $this->description,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'expected_date' => $this->expected_date,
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
            <flux:heading size="xl" level="1">{{ __('Add Scheduler') }}</flux:heading>
            <x-about.help topic="schedulers" />
        </div>
        <flux:subheading size="lg" class="mb-6">{{ __('Enter the details of the scheduled transaction you want to add.') }}</flux:subheading>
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
            <flux:label badge="required">{{ __('Expected Date') }}</flux:label>
            <flux:input wire:model="expected_date" type="date" />
            <flux:error name="expected_date" />
            <flux:description>{{ __('Only the day are important.') }}</flux:description>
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
            @foreach($this->transaction_types as $type)
            <flux:radio value="{{ $type->value }}">
                {{ __("transaction_type.$type->value") }}
            </flux:radio>
            @endforeach
        </flux:radio.group>
        <flux:button class="mt-4" icon:trailing="check" type="submit">
            {{ __('Add Scheduler') }}
        </flux:button>
    </form>
</main>
