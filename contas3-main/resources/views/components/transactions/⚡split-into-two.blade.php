<?php

use App\Concerns\TransactionValidationRules;
use App\Contracts\EditsTransactions;
use Livewire\Component;
use Livewire\Attributes\Locked;

new class extends Component
{
    use TransactionValidationRules;

    #[Locked]
    public $transaction;

    public $first_description;

    public $second_description;

    public $first_amount;

    public $second_amount;

    public function mount($transaction)
    {
        $this->transaction = $transaction;
        $this->first_description = $transaction->description;
        $this->second_description = $transaction->description;
        $this->first_amount = $transaction->amount / 2;
        $this->second_amount = $transaction->amount / 2;
    }

    public function updated($property, $value)
    {
        if ($property === 'first_amount' || $property === 'second_amount') {
            $total = abs(floatval(str_replace(',', '', $this->first_amount))) + abs(floatval(str_replace(',', '', $this->second_amount)));
            if ($total !== abs(floatval(str_replace(',', '', $this->transaction->amount)))) {
                $this->addError('amount_mismatch', __('The sum of the two amounts must equal :amount, the original transaction amount.', ['amount' => money(abs($this->transaction->amount))]));
            } else {
                $this->resetErrorBag('amount_mismatch');
            }
        }
    }

    public function calculateAmount($who)
    {
        if ($who === 'first') {
            $this->first_amount = abs(floatval(str_replace(',', '', $this->transaction->amount))) - abs(floatval(str_replace(',', '', $this->second_amount)));
        }

        if ($who === 'second') {
            $this->second_amount = abs(floatval(str_replace(',', '', $this->transaction->amount))) - abs(floatval(str_replace(',', '', $this->first_amount)));
        }
    }

    public function save()
    {
        $this->validate([
            'first_description' => $this->descriptionRules(),
            'second_description' => $this->descriptionRules(),
            'first_amount' => $this->amountRules(),
            'second_amount' => $this->amountRules(),
        ]);

        $total = abs(floatval(str_replace(',', '', $this->first_amount))) + abs(floatval(str_replace(',', '', $this->second_amount)));
        if ($total !== abs(floatval(str_replace(',', '', $this->transaction->amount)))) {
            $this->addError('amount_mismatch', __('The sum of the two amounts must equal :amount, the original transaction amount.', ['amount' => money(abs($this->transaction->amount))]));
            return;
        }

        app(EditsTransactions::class)->splitTransaction(
            transaction: $this->transaction,
            input: [
                [
                    'description' => $this->first_description,
                    'amount' => floatval(str_replace(',', '', $this->first_amount)),
                ],
                [
                    'description' => $this->second_description,
                    'amount' => floatval(str_replace(',', '', $this->second_amount)),
                ]
            ],
        );

        $this->dispatch('transaction-splited', transaction_id: $this->transaction->id);
    }
};
?>

<div class="w-full">
    <flux:heading size="lg">{{ __('Split Transaction') }}</flux:heading>
    <flux:text class="mt-2">{{ __('This transaction will be split into two separate transactions.') }}</flux:text>
    <flux:error name="amount_mismatch" />
    <form class="space-y-6 mb-6 w-full mt-4" wire:submit.prevent="save">
        <div class="grid grid-cols-1 gap-4">
            <flux:field>
                <flux:label>{{ __('First Description') }}</flux:label>
                <flux:input wire:model="first_description" />
                <flux:error name="first_description" />
            </flux:field>
            <flux:field>
                <div class="flex items-center justify-between">
                    <flux:label>{{ __('First Amount') }}</flux:label>
                    <flux:link as="button" wire:click.prevent="calculateAmount('first')" class="text-sm">{{ __('Calculate') }}</flux:link>
                </div>
                <flux:input.group>
                    <flux:input.group.prefix>{{ __('R$') }}</flux:input.group.prefix>
                    <flux:input mask:dynamic="$money($input)" wire:model.live="first_amount" />
                </flux:input.group>
                <flux:error name="first_amount" />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Second Description') }}</flux:label>
                <flux:input wire:model="second_description" />
                <flux:error name="second_description" />
            </flux:field>
            <flux:field>
                <div class="flex items-center justify-between">
                    <flux:label>{{ __('Second Amount') }}</flux:label>
                    <flux:link as="button" wire:click.prevent="calculateAmount('second')" class="text-sm">{{ __('Calculate') }}</flux:link>
                </div>
                <flux:input.group>
                    <flux:input.group.prefix>{{ __('R$') }}</flux:input.group.prefix>
                    <flux:input mask:dynamic="$money($input)" wire:model.live="second_amount" />
                </flux:input.group>
                <flux:error name="second_amount" />
            </flux:field>
        </div>
        <flux:button class="mt-4" type="submit">{{ __('Split Transaction') }}</flux:button>
    </form>
</div>
