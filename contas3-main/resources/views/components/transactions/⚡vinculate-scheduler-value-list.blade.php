<?php

use App\Concerns\Live\WithCurrentFamily;
use App\Contracts\AdjustsScheduledTransactionValueWithTransactions;
use App\Contracts\GetsScheduledTransactions;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

new class extends Component
{
    use WithCurrentFamily;

    public $scheduled_transaction;

    public $date;

    public $transaction_searchers = [];

    public $selected_transactions_to_vinculate = [];

    public $selected_transactions_sum_to_balance = [];

    public $count = 0;

    public $contains_pending_updates = false;

    public function mount($scheduled_transaction, $date)
    {
        $this->refreshCurrentFamily();
        $this->scheduled_transaction = $scheduled_transaction;
        $this->date = Carbon::parse($date);
    }

    public function updated($name, $value)
    {
        if ($name === 'selected_transactions_to_vinculate') {
            $this->contains_pending_updates = true;
        }
    }

    public function searchedTransactions($index): Collection
    {
        return (! $this->current_family) ? collect() : $this->current_family->transactions()
            ->when($this->transaction_searchers[$index] ?? null, function (Builder $query) use ($index) {
                $query->whereLike(DB::raw("CONCAT(transactions.description, ' - ', transactions.amount, ' - ', transactions.payment_date)"), '%'.trim($this->transaction_searchers[$index]).'%');
            })
            ->orderByDesc('transactions.payment_date')
            ->limit(20)
            ->get();
    }

    public function increment()
    {
        $this->selected_transactions_sum_to_balance[$this->count] = true;
        $this->count++;
    }

    public function remove($index)
    {
        $this->selected_transactions_to_vinculate[$index] = null;
        $this->transaction_searchers[$index] = null;
        $this->selected_transactions_sum_to_balance[$index] = true;
        $this->contains_pending_updates = true;
    }

    public function save()
    {
        DB::transaction(function () {
            foreach (collect($this->selected_transactions_to_vinculate)->filter() as $index => $transaction_id) {
                app(AdjustsScheduledTransactionValueWithTransactions::class)->adjustScheduledTransactionValueWithTransaction(
                    Transaction::findOrFail($transaction_id),
                    $this->scheduled_transaction,
                    $this->date->month,
                    $this->date->year,
                    (bool) ($this->selected_transactions_sum_to_balance[$index] ?? true),
                );
            }
        });

        $this->contains_pending_updates = false;
        $this->scheduled_transaction = app(GetsScheduledTransactions::class)->findScheduledTransaction($this->scheduled_transaction->signature, $this->date->month, $this->date->year);
        $this->selected_transactions_to_vinculate = [];
        $this->transaction_searchers = [];
        $this->selected_transactions_sum_to_balance = [];
        $this->count = 0;

        $this->dispatch('scheduled-transaction-value-adjusted', scheduled_transaction_id: $this->scheduled_transaction->id);
    }
};
?>

<div class="w-full">
    <form class="space-y-6 mb-6 w-full" wire:submit.prevent="save">
        <div>
            <flux:heading size="lg">{{ __('Link Transactions to Scheduler Value') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Choose the transactions that should be linked to this scheduler for the month. Uncheck "Count towards scheduler balance" to record a link without changing the scheduler value for that month.') }}</flux:text>
        </div>
        <div class="grid grid-cols-1 gap-4">
            @foreach (range(0, $count) as $index)
            <div class="space-y-2">
                <div class="flex items-center gap-2">
                    <flux:select class="flex-1" wire:model.live="selected_transactions_to_vinculate.{{ $index }}" variant="combobox" :filter="false">
                        <x-slot name="input">
                            <flux:select.input wire:model.live="transaction_searchers.{{ $index }}" />
                        </x-slot>
                        @foreach($this->searchedTransactions($index) as $transaction)
                        <flux:select.option value="{{ $transaction->id }}" wire:key="{{ $transaction->id }}">
                            {{ $transaction->payment_date->format('Y-m-d') }} - R$ {{ money($transaction->amount) }} - {{ $transaction->description }}
                        </flux:select.option>
                        @endforeach
                        <x-slot name="empty">
                            <flux:select.option.empty when-loading="{{ __('Loading transactions...') }}">
                                {{ __('No transactions found.') }}
                            </flux:select.option.empty>
                        </x-slot>
                    </flux:select>
                    <flux:icon.x-mark class="flex-none" wire:click="remove({{ $index }})" />
                </div>
                <flux:checkbox wire:model.live="selected_transactions_sum_to_balance.{{ $index }}" :label="__('Count towards scheduler balance')" />
            </div>
            @endforeach
            <flux:icon.plus wire:click="increment" />
            @if ($this->contains_pending_updates)
            <flux:text color="red" size="sm">
                {{ __('You have unsaved changes.') }}
            </flux:text>
            @endif
        </div>
        <flux:button class="mt-4" type="submit" :disabled="!$contains_pending_updates">
            {{ __('Link Transactions') }}
        </flux:button>
    </form>
</div>
