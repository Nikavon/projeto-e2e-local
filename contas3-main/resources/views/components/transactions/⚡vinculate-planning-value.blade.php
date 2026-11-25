<?php

use App\Contracts\AdjustsPlannedTransactionValueWithTransactions;
use App\Contracts\GetsPlannedTransactions;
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

    public function mount($transaction, $family)
    {
        $this->transaction = $transaction;
        $this->family = $family;
        $this->month = ($transaction->debit_date ?? $transaction->payment_date)->format('Y-m-d');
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

        app(AdjustsPlannedTransactionValueWithTransactions::class)->adjustPlannedTransactionValueWithTransaction(
            $this->transaction,
            $planned_transaction,
            $date->month,
            $date->year,
            $this->sum_to_balance,
        );

        $this->dispatch('planning-value-adjusted', transaction_id: $this->transaction->id);
    }
};
?>

<div class="w-full">
    <form class="space-y-6 mb-6 w-full" wire:submit.prevent="save">
        <div>
            <flux:heading size="lg">{{ __('Link Transaction to Planning Value') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Choose the planning and the month this transaction should be linked to. Uncheck "Count towards planning balance" to record the link without changing the planning value for that month.') }}</flux:text>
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
        </div>
        <flux:button class="mt-4" type="submit" :disabled="!$selected_planned_transaction_id">
            {{ __('Link Transaction') }}
        </flux:button>
    </form>
</div>
