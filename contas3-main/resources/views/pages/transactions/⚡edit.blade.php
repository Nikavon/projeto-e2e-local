<?php

use App\Concerns\Live\Properties\WithCurrentFamilyAccountsProperty;
use App\Concerns\Live\Properties\WithTransactionTypesProperty;
use App\Concerns\Live\WithCheckAccountsExistence;
use App\Concerns\TransactionsUtils;
use App\Concerns\TransactionValidationRules;
use App\Contracts\DeletesTransactions;
use App\Contracts\EditsTransactions;
use App\Enums\TransactionTypes;
use App\Models\Account;
use App\Models\Transaction;
use Flux\Flux;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Edit Transaction')] class extends Component {
    use WithCurrentFamilyAccountsProperty, WithTransactionTypesProperty, WithCheckAccountsExistence, TransactionsUtils, TransactionValidationRules;

    #[Locked]
    public $id;

    public $account_id;

    public $description;

    public $amount;

    public $payment_date;

    public $debit_date;

    public $type;

    public $status;

    public $import_hash;

    public function mount($id)
    {
        $transaction = Transaction::find($id);

        if ($transaction === null) {
            abort(404);
        }

        $this->refreshCurrentFamily();
        $this->checkAccountsExistence($this->current_family);

        $this->account_id = $transaction->account_id;
        $this->description = $transaction->description;
        $this->amount = $transaction->amount;
        $this->payment_date = $transaction->payment_date->format('Y-m-d');
        $this->type = $transaction->type->value;
        $this->status = $transaction->status->value;
        $this->debit_date = $transaction->debit_date?->format('Y-m-d');
        $this->import_hash = $transaction->import_hash;
    }

    public function save()
    {
        $this->amount = floatval(str_replace(',', '', $this->amount)); // Remove the mask formatting for amount and convert to float
        $this->status = $this->getStatusBasedOnType($this->type);
        $this->debit_date = $this->getDebitDateIfNeeded(['description' => $this->description, 'payment_date' => $this->payment_date], Account::findOrFail($this->account_id));

        $this->validate($this->transactionRules());

        app(EditsTransactions::class)->editTransaction([
            'id' => $this->id,
            'account_id' => $this->account_id,
            'description' => $this->description,
            'amount' => $this->amount,
            'payment_date' => $this->payment_date,
            'debit_date' => $this->debit_date,
            'type' => $this->type,
            'status' => $this->status,
            'import_hash' => $this->import_hash,
        ]);

        return $this->redirectRoute('transactions', navigate: true);
    }

    public function deleteTransaction()
    {
        app(DeletesTransactions::class)->deleteTransaction($this->id);

        return $this->redirectRoute('transactions', navigate: true);
    }
};
?>

<main>
    <div class="relative mb-6 w-full">
        <div class="flex items-center gap-1">
            <flux:heading size="xl" level="1">{{ __('Edit Transaction') }}</flux:heading>
            <x-about.help topic="transactions" />
        </div>
        <flux:subheading size="lg" class="mb-6">{{ __('Enter the details of the transaction you want to edit.') }}</flux:subheading>
        <flux:separator variant="subtle" />
    </div>
    <form class="space-y-6 mb-6 w-full" wire:submit.prevent="save">
        <flux:field>
            <flux:label badge="Required">{{ __('Description') }}</flux:label>
            <flux:input placeholder="{{ __('e.g. Grocery shopping') }}" wire:model="description" />
            <flux:error name="description" />
        </flux:field>
        <flux:field>
            <flux:label badge="Required">{{ __('Amount') }}</flux:label>
            <flux:input.group>
                <flux:input.group.prefix>{{ __('R$') }}</flux:input.group.prefix>
                <flux:input mask:dynamic="$money($input)" value="1.00" placeholder="{{ __('e.g. 50.00') }}" wire:model="amount" />
            </flux:input.group>
            <flux:error name="amount" />
        </flux:field>
        <flux:field>
            <flux:label badge="Required">{{ __('Payment Date') }}</flux:label>
            <flux:input type="date" wire:model="payment_date" />
            <flux:error name="payment_date" />
        </flux:field>
        <flux:radio.group class="flex-col md:flex-row h-full md:h-10 gap-2 md:gap-0" wire:model="type" badge="Required" label="{{ __('Type') }}" variant="segmented">
            @foreach($this->transaction_types as $type)
            <flux:radio value="{{ $type->value }}">
                {{ __("transaction_type.$type->value") }}
            </flux:radio>
            @endforeach
        </flux:radio.group>
        <flux:field>
            <flux:label badge="Required">{{ __('Account') }}</flux:label>
            <flux:select wire:model="account_id">
                @foreach($this->accounts as $account)
                <flux:select.option value="{{ $account->id }}">
                    {{ $account->name }}
                </flux:select.option>
                @endforeach
            </flux:select>
        </flux:field>
        <flux:field>
            <flux:label>{{ __('Import Hash') }}</flux:label>
            <flux:input wire:model="import_hash" />
            <flux:error name="import_hash" />
            <flux:description>{{ __('Optional field to link this transaction to an import batch.') }}</flux:description>
        </flux:field>
        <flux:button class="mt-4" icon:trailing="check" type="submit">
            {{ __('Save') }}
        </flux:button>
    </form>
    <section class="relative mb-6 w-full">
        <flux:separator variant="subtle" />
        <flux:subheading size="lg" class="mt-6">{{ __('Delete Transaction') }}</flux:subheading>
        <flux:text class="mb-4">
            {{ __('If you want to delete this transaction instead, click the button below.') }}
        </flux:text>
        <flux:modal.trigger name="delete-transaction">
            <flux:button variant="danger" icon:trailing="trash">
                {{ __('Delete') }}
            </flux:button>
        </flux:modal.trigger>
        <flux:modal name="delete-transaction" class="md:w-96">
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Delete Transaction') }}</flux:heading>
                    <flux:text class="mt-2">{{ __('Are you sure you want to delete this transaction?') }}</flux:text>
                </div>
                <flux:button variant="danger" icon:trailing="trash" wire:click="deleteTransaction">
                    {{ __('Yes, delete this transaction') }}
                </flux:button>
            </div>
        </flux:modal>
    </section>
</main>
