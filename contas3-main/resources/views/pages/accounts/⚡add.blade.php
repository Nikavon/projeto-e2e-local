<?php

use App\Concerns\Live\Properties\WithAccountTypesProperty;
use App\Concerns\Live\Properties\WithBanksProperty;
use App\Concerns\Live\WithCurrentFamily;
use App\Concerns\AccountValidationRules;
use App\Contracts\CreatesNewAccounts;
use App\Enums\AccountTypes;
use App\Enums\Banks;
use Livewire\Component;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;

new #[Title('Add Account')] class extends Component
{
    use WithAccountTypesProperty, WithBanksProperty, WithCurrentFamily, AccountValidationRules;

    public $name;

    public $description;

    public $bank;

    public $family_id;

    public $type;

    public $due_date;

    public $closing_date;

    public $show_credit_card_fields;

    public function mount()
    {
        $this->type = AccountTypes::CURRENCY_ACCOUNT->value;
        $this->bank = Banks::BANCO_DO_BRASIL->value;
        $this->family_id = $this->current_family?->id;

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

        app(CreatesNewAccounts::class)->createAccount([
            'name' => $this->name,
            'description' => $this->description ?? null,
            'bank' => $this->bank,
            'family_id' => $this->family_id,
            'type' => $this->type,
            'due_date' => $this->show_credit_card_fields ? $this->due_date : null,
            'closing_date' => $this->show_credit_card_fields ? $this->closing_date : null,
        ]);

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
            <flux:heading size="xl" level="1">{{ __('Add Account') }}</flux:heading>
            <x-about.help topic="accounts" />
        </div>
        <flux:subheading size="lg" class="mb-6">{{ __('Enter the details of the bank account you want to add.') }}</flux:subheading>
        <flux:separator variant="subtle" />
    </div>
    <form class="space-y-6" wire:submit.prevent="save">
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
            {{ __('Add Account') }}
        </flux:button>
    </form>
</main>
