<?php

use App\Concerns\Live\Properties\WithAccountTypesProperty;
use App\Concerns\Live\Properties\WithBanksProperty;
use App\Concerns\AccountsUtils;
use App\Concerns\AccountValidationRules;
use App\Contracts\DeletesAccounts;
use App\Contracts\EditsAccounts;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Models\Account;
use Livewire\Component;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;

new #[Title('Edit Account')] class extends Component
{
    use WithAccountTypesProperty, WithBanksProperty, AccountsUtils, AccountValidationRules;

    #[Locked]
    public $id;

    public $name;

    public $description;

    public $bank;

    #[Locked]
    public $family_id;

    public $type;

    public $due_date;

    public $closing_date;

    public $show_credit_card_fields;

    public function mount($id)
    {
        $account = Account::find($id);

        if ($account === null) {
            abort(404);
        }

        $this->id = $id;
        $this->name = $account->name;
        $this->description = $account->description;
        $this->bank = $account->bank->value;
        $this->family_id = $account->family_id;
        $this->type = $account->type->value;
        $this->due_date = $account->due_date?->format('Y-m-d');
        $this->closing_date = $account->closing_date?->format('Y-m-d');

        $this->updateShowCreditCardFields();
    }

    public function updated($property)
    {
        if ($property === 'type') {
            $this->updateShowCreditCardFields();
        }
    }

    public function save()
    {
        $this->validate($this->accountRules($this->isCreditCard($this->type)));

        app(EditsAccounts::class)->editAccount([
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'bank' => $this->bank,
            'family_id' => $this->family_id,
            'type' => $this->type,
            'due_date' => $this->show_credit_card_fields ? $this->due_date : null,
            'closing_date' => $this->show_credit_card_fields ? $this->closing_date : null,
        ]);

        return $this->redirectRoute('accounts', navigate: true);
    }

    public function deleteAccount()
    {
        app(DeletesAccounts::class)->deleteAccount($this->id);

        return $this->redirectRoute('accounts', navigate: true);
    }

    private function updateShowCreditCardFields()
    {
        $this->show_credit_card_fields = $this->type == AccountTypes::CREDIT_CARD->value;
    }
};
?>

<main>
    <div class="relative mb-6 w-full">
        <div class="flex items-center gap-1">
            <flux:heading size="xl" level="1">{{ __('Edit Account') }}</flux:heading>
            <x-about.help topic="accounts" />
        </div>
        <flux:subheading size="lg" class="mb-6">{{ __('Enter the details of the bank account you want to edit.') }}</flux:subheading>
        <flux:separator variant="subtle" />
    </div>
    <form class="space-y-6 mb-6 w-full" wire:submit.prevent="save">
        <flux:field>
            <flux:label badge="Required">{{ __('Account Name') }}</flux:label>
            <flux:input wire:model="name" type="text" />
            <flux:error name="name" />
        </flux:field>
        <flux:field>
            <flux:label>{{ __('Description') }}</flux:label>
            <flux:textarea wire:model="description" rows="2" />
            <flux:error name="description" />
        </flux:field>
        <flux:radio.group wire:model="bank" label="{{ __('Bank') }}" variant="segmented">
            @foreach($this->banks as $bank)
            <flux:radio value="{{ $bank->value }}">
                {{ __("banks.$bank->value") }}
            </flux:radio>
            @endforeach
        </flux:radio.group>
        <flux:radio.group wire:model.live="type" label="{{ __('Type') }}" variant="segmented">
            @foreach($this->account_types as $type)
            <flux:radio value="{{ $type->value }}">
                {{ __("account_types.$type->value") }}
            </flux:radio>
            @endforeach
        </flux:radio.group>
        <flux:field wire:show="show_credit_card_fields" x-transition.duration.500ms>
            <flux:label badge="Required">{{ __('Due Date') }}</flux:label>
            <flux:input wire:model="due_date" type="date" />
            <flux:error name="due_date" />
            <flux:description>{{ __('Only the day are important.') }}</flux:description>
        </flux:field>
        <flux:field wire:show="show_credit_card_fields" x-transition.duration.500ms>
            <flux:label badge="Required">{{ __('Closing Date') }}</flux:label>
            <flux:input wire:model="closing_date" type="date" />
            <flux:error name="closing_date" />
            <flux:description>{{ __('Only the day are important.') }}</flux:description>
        </flux:field>
        <flux:button class="mt-4" icon:trailing="check" type="submit">
            {{ __('Save Account') }}
        </flux:button>
    </form>
    <section class="relative mb-6 w-full">
        <flux:separator variant="subtle" />
        <flux:subheading size="lg" class="mt-6">{{ __('Delete Account') }}</flux:subheading>
        <flux:text class="mb-4">
            {{ __('If you want to delete this account instead, click the button below.') }}
        </flux:text>
        <flux:modal.trigger name="delete-account">
            <flux:button variant="danger" icon:trailing="trash">
                {{ __('Delete') }}
            </flux:button>
        </flux:modal.trigger>
        <flux:modal name="delete-account" class="md:w-96">
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Delete Account') }}</flux:heading>
                    <flux:text class="mt-2">{{ __('Are you sure you want to delete this account?') }}</flux:text>
                </div>
                <flux:button variant="danger" icon:trailing="trash" wire:click="deleteAccount">
                    {{ __('Yes, delete this account') }}
                </flux:button>
            </div>
        </flux:modal>
    </section>
</main>
