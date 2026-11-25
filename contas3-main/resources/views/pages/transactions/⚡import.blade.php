<?php

use App\Concerns\Live\Properties\WithCurrentFamilyAccountsProperty;
use App\Concerns\Live\Properties\WithImportTransactionsFileTypesProperty;
use App\Concerns\Live\WithCurrentFamily;
use App\Concerns\Live\WithCheckAccountsExistence;
use App\Concerns\TransactionsUtils;
use App\Contracts\CreatesNewTransactions;
use App\Contracts\ProcessNubankCreditCardFiles;
use App\Contracts\ProcessNubankCurrencyFiles;
use App\Contracts\RemovesDuplicatedTransactions;
use App\Enums\ImportTransactionsFileTypes;
use App\Models\Account;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Import Transactions')] class extends Component
{
    use WithCurrentFamilyAccountsProperty, WithImportTransactionsFileTypesProperty, TransactionsUtils, WithFileUploads, WithCurrentFamily, WithCheckAccountsExistence;

    public $csv_files = [];

    public $file_type;

    public $account_id;

    public $transactions;

    public $import_error_message;

    public $selected_transactions;

    public function mount()
    {
        $this->refreshCurrentFamily();
        $this->checkAccountsExistence($this->current_family);
        $this->account_id = $this->current_family?->accounts()->first()?->id;
        $this->file_type = ImportTransactionsFileTypes::NUBANK_CURRENCY->value;
    }

    public function removeCsv($index)
    {
        $csv = $this->csv_files[$index];
        $csv->delete();
        unset($this->csv_files[$index]);
        $this->csv_files = array_values($this->csv_files);
    }

    public function process()
    {
        $this->import_error_message = null;

        $this->validate([
            'csv_files' => ['required', 'array'],
            'csv_files.*' => ['file', 'mimes:csv'],
            'file_type' => ['required', Rule::enum(ImportTransactionsFileTypes::class)],
        ]);

        $this->transactions = collect();
        try {
            foreach ($this->csv_files as $csv_file) {
                match ($this->file_type) {
                    ImportTransactionsFileTypes::NUBANK_CARD->value => $this->transactions->push(...$this->processNubankCreditCardFile($csv_file)),
                    ImportTransactionsFileTypes::NUBANK_CURRENCY->value => $this->transactions->push(...$this->processNubankCurrencyFile($csv_file)),
                    default => throw new LogicException('Unsupported file type.'),
                };
            }
        } catch (Exception $e) {
            $this->import_error_message = $e->getMessage();
            return;
        }

        $this->transactions = app(RemovesDuplicatedTransactions::class)->removeDuplicateTransactions($this->transactions);

        $this->transactions = $this->transactions->sortByDesc('payment_date')->toArray();

        $this->selected_transactions = array_keys($this->transactions);
    }

    public function saveSelectedTransactions()
    {
        $transactionsToSave = collect($this->transactions)->only($this->selected_transactions);
        $account = Account::findOrFail($this->account_id);
        $input = [];

        foreach ($transactionsToSave as $transaction) {
            $input[] = [
                'account_id' => $this->account_id,
                'description' => $transaction['description'],
                'amount' => $transaction['amount'],
                'payment_date' => $transaction['payment_date'],
                'debit_date' => $this->getDebitDateIfNeeded($transaction, $account),
                'type' => $transaction['type'],
                'status' => $this->getStatusBasedOnType($transaction['type']),
                'import_hash' => $transaction['import_hash'],
            ];
        }

        app(CreatesNewTransactions::class)->createTransactions($input);

        return $this->redirectRoute('transactions', navigate: true);
    }

    private function processNubankCreditCardFile($csv_file)
    {
        return app(ProcessNubankCreditCardFiles::class)->processNubankCreditCardFile($csv_file);
    }

    private function processNubankCurrencyFile($csv_file)
    {
        return app(ProcessNubankCurrencyFiles::class)->processNubankCurrencyFile($csv_file);
    }
};
?>

<main>
    <div class="relative mb-6 w-full">
        <div class="flex items-center gap-1">
            <flux:heading size="xl" level="1">{{ __('Import Transactions') }}</flux:heading>
            <x-about.help topic="transactions" />
        </div>
        <flux:subheading size="lg" class="mb-6">{{ __('Upload a CSV file to import your transactions.') }}</flux:subheading>
        <flux:separator variant="subtle" />
    </div>
    <form class="space-y-6 mb-6 w-full" wire:submit.prevent="process">
        <flux:field>
            <flux:file-upload wire:model="csv_files" multiple label="Upload files">
                <flux:file-upload.dropzone heading="Drop files or click to browse" text="CSV up to 10MB" with-progress inline />
            </flux:file-upload>
            <div class="mt-3 flex flex-col gap-2">
                @foreach ($csv_files as $index => $csv)
                <flux:file-item :heading="$csv->getClientOriginalName()" :size="$csv->getSize()">
                    <x-slot name="actions">
                        <flux:file-item.remove wire:click="removeCsv({{ $index }})" aria-label="{{ __('Remove file %s', [$csv->getClientOriginalName()]) }}" />
                    </x-slot>
                </flux:file-item>
                @endforeach
            </div>
        </flux:field>
        <flux:field>
            <flux:label badge="Required">{{ __('File Type') }}</flux:label>
            <flux:radio.group wire:model.live="file_type">
                @foreach ($this->import_transactions_file_types as $type)
                <flux:radio value="{{ $type->value }}" label='{{ __("import_transactions_file_types.$type->value") }}' />
                @endforeach
            </flux:radio.group>
        </flux:field>
        <flux:field>
            <flux:label badge="Required">{{ __('Account') }}</flux:label>
            <flux:select wire:model.live="account_id">
                @foreach ($this->accounts as $account)
                <flux:select.option value="{{ $account->id }}">
                    {{ $account->name }}
                </flux:select.option>
                @endforeach
            </flux:select>
        </flux:field>
        <flux:button class="mt-4" icon:trailing="arrow-left-end-on-rectangle" type="submit">
            {{ __('Process Import') }}
        </flux:button>
        @if ($import_error_message)
        <flux:text color="red" class="mt-4">{{ __('An error occurred while processing the file:') }} {{ $import_error_message }}</flux:text>
        @endif
    </form>
    <flux:separator class="mb-6" variant="subtle" />
    @if ($transactions === null)
    <section class="flex flex-col items-center justify-center gap-6 w-full">
        <div class="flex items-center gap-4">
            <flux:icon name="document-text" />
            <div>
                <flux:heading size="md">{{ __('No transactions to display.') }}</flux:heading>
                <flux:text>{{ __('Upload a CSV file to import your transactions.') }}</flux:text>
            </div>
        </div>
    </section>
    @elseif (empty($transactions))
    <section class="flex flex-col items-center justify-center gap-6 w-full">
        <div class="flex items-center gap-4">
            <flux:icon name="document-text" />
            <div>
                <flux:heading size="md">{{ __('No transactions found to be imported.') }}</flux:heading>
                <flux:text>{{ __('The uploaded CSV file does not contain any transactions to import or only contains duplicates.') }}</flux:text>
            </div>
        </div>
    </section>
    @else
    <section class="w-full">
        <div class="mb-6">
            <flux:heading size="lg" class="mb-2">{{ __('Imported Transactions') }}</flux:heading>
            <flux:text>{{ __('Review the transactions that were imported from the CSV file. Select the ones you want to import. Duplicated transactions will be ignored automatically, based on their hash.') }}</flux:text>
        </div>
        <flux:table class="mb-4">
            <flux:table.columns sticky class="bg-white dark:bg-neutral-800">
                <flux:table.column width="0"></flux:table.column>
                <flux:table.column>{{ __('Description') }}</flux:table.column>
                <flux:table.column sortable sorted direction="desc">{{ __('Date') }}</flux:table.column>
                <flux:table.column sortable>{{ __('Amount') }}</flux:table.column>
                <flux:table.column width="0"></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach($transactions as $key => $transaction)
                <flux:table.row>
                    <flux:table.cell width="0">
                        <flux:checkbox value="{{ $key }}" wire:model="selected_transactions" />
                    </flux:table.cell>
                    <flux:table.cell>
                        <flux:input wire:model="transactions.{{ $key }}.description" />
                    </flux:table.cell>
                    <flux:table.cell>{{ Carbon::createFromFormat('Y-m-d', $transaction['payment_date'])->isoFormat('MMM D, YYYY') }}</flux:table.cell>
                    <flux:table.cell variant="strong">R${{ money($transaction['amount']) }}</flux:table.cell>
                    <flux:table.cell width="0">
                        <flux:tooltip content="{{ __('Copy Hash') }}">
                            <flux:button size="xs" icon:trailing="hashtag" wire:click="$js.copyToClipboard('{{ $transaction['import_hash'] }}')"></flux:button>
                        </flux:tooltip>
                    </flux:table.cell>
                </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
        <div class="mb-4">
            <flux:button icon:trailing="check" wire:click="saveSelectedTransactions">
                {{ __('Import Selected Transactions') }}
            </flux:button>
        </div>
    </section>
    @endif
</main>

@script
<script>
    $js('copyToClipboard', (text) => {
        navigator.clipboard.writeText(text);
        Flux.toast('{{ __("Hash copied to clipboard") }}');
    });
</script>
@endscript
