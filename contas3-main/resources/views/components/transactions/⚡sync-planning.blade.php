<?php

use App\Contracts\GetsPlannedTransactions;
use App\Contracts\VinculateTransactionsToPlannedTransactions;
use App\Models\PlannedTransaction;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public $transaction;

    #[Locked]
    public $family;

    public $month;

    public $planned_transaction_searcher;

    public $selected_planned_transaction_id;

    public $sum_to_balance = true;

    public $previous_planned_transaction_id;

    public $contains_pending_updates = false;

    public function mount($transaction, $family)
    {
        $this->transaction = $transaction;
        $this->family = $family;
        $this->month = $transaction->payment_date->format('Y-m-d');

        $existing_planned_transaction = $transaction->planned_transactions->first();
        if ($existing_planned_transaction) {
            $this->selected_planned_transaction_id = $existing_planned_transaction->id;
            $this->planned_transaction_searcher = $existing_planned_transaction->description;
            $this->sum_to_balance = $existing_planned_transaction->pivot->sum_to_balance;
            $this->previous_planned_transaction_id = $existing_planned_transaction->id;
        }
    }

    public function updated($name, $value)
    {
        if (in_array($name, ['month', 'selected_planned_transaction_id', 'sum_to_balance'])) {
            $this->contains_pending_updates = true;
        }
    }

    public function searchedPlannedTransactions(): Collection
    {
        if (! $this->family || ! $this->month || ! Carbon::hasFormat($this->month, 'Y-m-d')) {
            return collect();
        }

        $date = Carbon::createFromFormat('Y-m-d', $this->month);

        return app(GetsPlannedTransactions::class)
            ->getPlannedTransactionsByMonthByFamily($this->family, $date->month, $date->year)
            ->when($this->planned_transaction_searcher, fn (Collection $collection) => $collection->filter(
                fn (PlannedTransaction $planned_transaction) => Str::contains(
                    Str::lower($planned_transaction->description),
                    Str::lower(trim($this->planned_transaction_searcher))
                )
            ))
            ->values();
    }

    public function save()
    {
        $this->validate([
            'selected_planned_transaction_id' => ['required', 'exists:planned_transactions,id'],
            'month' => ['required', 'date_format:Y-m-d'],
        ]);

        $date = Carbon::createFromFormat('Y-m-d', $this->month);
        $planned_transaction = PlannedTransaction::findOrFail($this->selected_planned_transaction_id);

        if ($this->previous_planned_transaction_id && $this->previous_planned_transaction_id != $planned_transaction->id) {
            $previous_planned_transaction = PlannedTransaction::find($this->previous_planned_transaction_id);
            if ($previous_planned_transaction) {
                app(VinculateTransactionsToPlannedTransactions::class)->detachTransactionFromPlannedTransaction($this->transaction, $previous_planned_transaction);
            }
        }

        app(VinculateTransactionsToPlannedTransactions::class)->attachTransactionToPlannedTransaction(
            $this->transaction,
            $planned_transaction,
            $date->month,
            $date->year,
            $this->sum_to_balance,
        );

        $this->previous_planned_transaction_id = $planned_transaction->id;
        $this->contains_pending_updates = false;

        $this->dispatch('planning-synced', transaction_id: $this->transaction->id);
    }
};
?>

<div class="w-full">
    <form class="space-y-6 mb-6 w-full" wire:submit.prevent="save">
        <div>
            <flux:heading size="lg">{{ __('Sync Transaction with Planning') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Choose the planning and the month this transaction should be synced with.') }}</flux:text>
        </div>
        <div class="grid grid-cols-1 gap-4">
            <flux:field>
                <flux:label>{{ __('Month') }}</flux:label>
                <flux:input wire:model.live="month" type="date" />
                <flux:error name="month" />
                <flux:description>{{ __('Only the month and year are important.') }}</flux:description>
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Planning') }}</flux:label>
                <flux:select wire:model.live="selected_planned_transaction_id" variant="combobox" :filter="false">
                    <x-slot name="input">
                        <flux:select.input wire:model.live="planned_transaction_searcher" />
                    </x-slot>
                    @foreach($this->searchedPlannedTransactions() as $planned_transaction)
                    <flux:select.option value="{{ $planned_transaction->id }}" wire:key="{{ $planned_transaction->id }}">
                        {{ $planned_transaction->description }} - R$ {{ money($planned_transaction->expected_amount) }}
                    </flux:select.option>
                    @endforeach
                    <x-slot name="empty">
                        <flux:select.option.empty when-loading="{{ __('Loading plannings...') }}">
                            {{ __('No plannings found.') }}
                        </flux:select.option.empty>
                    </x-slot>
                </flux:select>
                <flux:error name="selected_planned_transaction_id" />
            </flux:field>
            <flux:checkbox wire:model.live="sum_to_balance" :label="__('Count towards planning balance')" />
            @if ($this->contains_pending_updates)
            <flux:text color="red" size="sm">
                {{ __('You have unsaved changes.') }}
            </flux:text>
            @endif
        </div>
        <flux:button class="mt-4" type="submit" :disabled="!$contains_pending_updates">
            {{ __('Sync Transaction') }}
        </flux:button>
    </form>
</div>
