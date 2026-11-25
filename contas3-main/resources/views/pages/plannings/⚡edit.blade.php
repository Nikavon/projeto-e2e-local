<?php

use App\Concerns\Live\Properties\WithFlowTypesProperty;
use App\Concerns\Live\WithCurrentTime;
use App\Concerns\PlannedTransactionValidationRules;
use App\Concerns\ScheduledTransactionsUtils;
use App\Contracts\DeletesPlannedTransactions;
use App\Contracts\EditsPlannedTransactions;
use App\Contracts\GetsPlannedTransactions;
use Carbon\Carbon;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Edit Planning')] class extends Component
{
    use WithFlowTypesProperty, ScheduledTransactionsUtils, PlannedTransactionValidationRules, WithCurrentTime;

    #[Locked]
    public $id;

    #[Locked]
    public $family_id;

    #[Locked]
    public $signature;

    public $description;

    public $start_date;

    public $end_date;

    public $expected_amount;

    public $type;

    public $save_method = 'this';

    public $delete_method = 'this-and-future';

    public function mount($signature, $date)
    {
        $this->setCurrentTime(Carbon::parse($date));
        $planned_transaction = app(GetsPlannedTransactions::class)->findPlannedTransaction($signature, $this->current_time->month, $this->current_time->year);

        if ($planned_transaction === null) {
            abort(404);
        }

        $this->family_id = $planned_transaction->family_id;
        $this->signature = $signature;
        $this->description = $planned_transaction->description;
        $this->start_date = $planned_transaction->start_date->format('Y-m-d');
        $this->end_date = $planned_transaction->end_date?->format('Y-m-d');
        $this->expected_amount = $planned_transaction->expected_amount;
        $this->type = $planned_transaction->type->value;
    }

    public function validateAndShowModal()
    {
        $this->expected_amount = floatval(str_replace(',', '', $this->expected_amount));
        $this->start_date = $this->prepateStartDate($this->start_date);
        $this->end_date = $this->prepareEndDate($this->end_date);

        $this->validate([
            ...$this->plannedTransactionRules(),
            'signature' => ['nullable'], // ignoring signature validation since it won't be changed
        ]);

        Flux::modal('confirm-edit')->show();
    }

    public function save()
    {
        $this->expected_amount = floatval(str_replace(',', '', $this->expected_amount));
        $this->start_date = $this->prepateStartDate($this->start_date);
        $this->end_date = $this->prepareEndDate($this->end_date);

        $this->validate([
            ...$this->plannedTransactionRules(),
            'signature' => ['nullable'], // ignoring signature validation since it won't be changed
        ]);

        match ($this->save_method) {
            'this' => $this->updateThisPlannedTransaction(),
            'this-and-future' => $this->updateThisAndFuturePlannedTransactions(),
            'all' => $this->updateAllPlannedTransactions(),
            default => throw new InvalidArgumentException('Invalid save method'),
        };

        $this->redirectRoute('home', navigate: true);
    }

    public function delete()
    {
        match ($this->delete_method) {
            'this-and-future' => app(DeletesPlannedTransactions::class)->deletePlannedTransactionForAllFutureMonthsAndYears(
                $this->signature,
                $this->current_time->month,
                $this->current_time->year,
            ),
            'all' => app(DeletesPlannedTransactions::class)->deleteAllTimePlannedTransaction($this->signature),
            default => throw new InvalidArgumentException('Invalid delete method'),
        };

        return $this->redirectRoute('home', navigate: true);
    }

    private function updateThisPlannedTransaction()
    {
        app(EditsPlannedTransactions::class)->editPlannedTransactionForMonthAndYear(
            signature: $this->signature,
            input: [
                'family_id' => $this->family_id,
                'description' => $this->description,
                'start_date' => $this->start_date,
                'end_date' => $this->end_date,
                'expected_amount' => $this->expected_amount,
                'type' => $this->type,
            ],
            month: $this->current_time->month,
            year: $this->current_time->year,
        );
    }

    private function updateThisAndFuturePlannedTransactions()
    {
        app(EditsPlannedTransactions::class)->editPlannedTransactionForAllFutureMonthsAndYears(
            signature: $this->signature,
            input: [
                'family_id' => $this->family_id,
                'description' => $this->description,
                'start_date' => $this->start_date,
                'end_date' => $this->end_date,
                'expected_amount' => $this->expected_amount,
                'type' => $this->type,
            ],
            month: $this->current_time->month,
            year: $this->current_time->year,
        );
    }

    private function updateAllPlannedTransactions()
    {
        app(EditsPlannedTransactions::class)->editAllTimePlannedTransaction(
            signature: $this->signature,
            input: [
                'family_id' => $this->family_id,
                'description' => $this->description,
                'start_date' => $this->start_date,
                'end_date' => $this->end_date,
                'expected_amount' => $this->expected_amount,
                'type' => $this->type,
            ],
         );
    }
};
?>

<main>
    <div class="relative mb-6 w-full">
        <div class="flex items-center gap-1">
            <flux:heading size="xl" level="1">{{ __('Edit Planning') }}</flux:heading>
            <x-about.help topic="plannings" />
        </div>
        <flux:subheading size="lg" class="mb-6">{{ __('Enter the details of the budget you want to edit.') }}</flux:subheading>
        <flux:separator variant="subtle" />
    </div>
    <form class="mb-6 space-y-6" wire:submit.prevent="validateAndShowModal">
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
            {{ __('Save') }}
        </flux:button>
    </form>
    <section class="relative mb-6 w-full">
        <flux:separator variant="subtle" />
        <flux:subheading size="lg" class="mt-6">{{ __('Delete Planning') }}</flux:subheading>
        <flux:text class="mb-4">
            {{ __('If you want to delete this planning instead, click the button below.') }}
        </flux:text>
        <flux:modal.trigger name="delete-planning">
            <flux:button variant="danger" icon:trailing="trash">
                {{ __('Delete') }}
            </flux:button>
        </flux:modal.trigger>
    </section>
    <flux:modal name="delete-planning" class="md:w-96">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Delete Planning') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Are you sure you want to delete this planning?') }}</flux:text>
            </div>
            <flux:radio.group wire:model.live="delete_method" label="{{ __('How do you want to delete it?') }}">
                <flux:radio value="this-and-future" label="{{ __('This and future plannings') }}" />
                <flux:radio value="all" label="{{ __('All plannings') }}" />
            </flux:radio.group>
            <flux:button variant="danger" icon:trailing="trash" wire:click="delete">
                {{ __('Yes, delete this planning') }}
            </flux:button>
        </div>
    </flux:modal>
    <flux:modal name="confirm-edit" class="md:w-96">
        <div class="space-y-6">
            <flux:radio.group wire:model.live="save_method" label="{{ __('How do you want to apply the changes?') }}">
                <flux:radio value="this" label="{{ __('This planning only') }}" />
                <flux:radio value="this-and-future" label="{{ __('This and future plannings') }}" />
                <flux:radio value="all" label="{{ __('All plannings') }}" />
            </flux:radio.group>
            <flux:button icon:trailing="check" wire:click="save">
                {{ __('Confirm') }}
            </flux:button>
        </div>
    </flux:modal>
</main>
