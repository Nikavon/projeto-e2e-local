<?php

use App\Contracts\GetsScheduledTransactions;
use App\Contracts\VinculateTransactionsToScheduledTransactions;
use App\Models\ScheduledTransaction;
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

    public $scheduled_transaction_searcher;

    public $selected_scheduled_transaction_id;

    public $sum_to_balance = true;

    public $previous_scheduled_transaction_id;

    public $contains_pending_updates = false;

    public function mount($transaction, $family)
    {
        $this->transaction = $transaction;
        $this->family = $family;
        $this->month = $transaction->payment_date->format('Y-m-d');

        $existing_scheduled_transaction = $transaction->scheduled_transactions->first();
        if ($existing_scheduled_transaction) {
            $this->selected_scheduled_transaction_id = $existing_scheduled_transaction->id;
            $this->scheduled_transaction_searcher = $existing_scheduled_transaction->description;
            $this->sum_to_balance = $existing_scheduled_transaction->pivot->sum_to_balance;
            $this->previous_scheduled_transaction_id = $existing_scheduled_transaction->id;
        }
    }

    public function updated($name, $value)
    {
        if (in_array($name, ['month', 'selected_scheduled_transaction_id', 'sum_to_balance'])) {
            $this->contains_pending_updates = true;
        }
    }

    public function searchedScheduledTransactions(): Collection
    {
        if (! $this->family || ! $this->month || ! Carbon::hasFormat($this->month, 'Y-m-d')) {
            return collect();
        }

        $date = Carbon::createFromFormat('Y-m-d', $this->month);

        return app(GetsScheduledTransactions::class)
            ->getScheduledTransactionsByMonthByFamily($this->family, $date->month, $date->year)
            ->when($this->scheduled_transaction_searcher, fn (Collection $collection) => $collection->filter(
                fn (ScheduledTransaction $scheduled_transaction) => Str::contains(
                    Str::lower($scheduled_transaction->description),
                    Str::lower(trim($this->scheduled_transaction_searcher))
                )
            ))
            ->values();
    }

    public function save()
    {
        $this->validate([
            'selected_scheduled_transaction_id' => ['required', 'exists:scheduled_transactions,id'],
            'month' => ['required', 'date_format:Y-m-d'],
        ]);

        $date = Carbon::createFromFormat('Y-m-d', $this->month);
        $scheduled_transaction = ScheduledTransaction::findOrFail($this->selected_scheduled_transaction_id);

        if ($this->previous_scheduled_transaction_id && $this->previous_scheduled_transaction_id != $scheduled_transaction->id) {
            $previous_scheduled_transaction = ScheduledTransaction::find($this->previous_scheduled_transaction_id);
            if ($previous_scheduled_transaction) {
                app(VinculateTransactionsToScheduledTransactions::class)->detachTransactionFromScheduledTransaction($this->transaction, $previous_scheduled_transaction);
            }
        }

        app(VinculateTransactionsToScheduledTransactions::class)->attachTransactionToScheduledTransaction(
            $this->transaction,
            $scheduled_transaction,
            $date->month,
            $date->year,
            $this->sum_to_balance,
        );

        $this->previous_scheduled_transaction_id = $scheduled_transaction->id;
        $this->contains_pending_updates = false;

        $this->dispatch('transaction-synced', transaction_id: $this->transaction->id);
    }
};
?>

<div class="w-full">
    <form class="space-y-6 mb-6 w-full" wire:submit.prevent="save">
        <div>
            <flux:heading size="lg">{{ __('Sync Transaction with Scheduler') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Choose the scheduler and the month this transaction should be synced with.') }}</flux:text>
        </div>
        <div class="grid grid-cols-1 gap-4">
            <flux:field>
                <flux:label>{{ __('Month') }}</flux:label>
                <flux:input wire:model.live="month" type="date" />
                <flux:error name="month" />
                <flux:description>{{ __('Only the month and year are important.') }}</flux:description>
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Scheduler') }}</flux:label>
                <flux:select wire:model.live="selected_scheduled_transaction_id" variant="combobox" :filter="false">
                    <x-slot name="input">
                        <flux:select.input wire:model.live="scheduled_transaction_searcher" />
                    </x-slot>
                    @foreach($this->searchedScheduledTransactions() as $scheduled_transaction)
                    <flux:select.option value="{{ $scheduled_transaction->id }}" wire:key="{{ $scheduled_transaction->id }}">
                        {{ $scheduled_transaction->description }} - R$ {{ money($scheduled_transaction->expected_amount) }}
                    </flux:select.option>
                    @endforeach
                    <x-slot name="empty">
                        <flux:select.option.empty when-loading="{{ __('Loading schedulers...') }}">
                            {{ __('No schedulers found.') }}
                        </flux:select.option.empty>
                    </x-slot>
                </flux:select>
                <flux:error name="selected_scheduled_transaction_id" />
            </flux:field>
            <flux:checkbox wire:model.live="sum_to_balance" :label="__('Count towards scheduler balance')" />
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
