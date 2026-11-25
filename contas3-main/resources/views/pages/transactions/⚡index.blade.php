<?php

use App\Concerns\Live\WithCurrentFamily;
use App\Concerns\Live\WithCurrentTime;
use App\Contracts\GetsTransactions;
use App\Enums\AccountTypes;
use App\Enums\TransactionStatuses;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Transactions')] class extends Component
{
    use WithCurrentFamily, WithCurrentTime;

    public ?int $selected_transaction_id = null;

    /** @var array<int, string> */
    public array $account_type_filter = [];

    /** @var array<int, string> */
    public array $status_filter = [];

    /** @var array<int, string> */
    public array $tag_filter = [];

    public function mount(): void
    {
        $this->account_type_filter = array_column(AccountTypes::cases(), 'value');
        $this->status_filter = array_column(TransactionStatuses::cases(), 'value');
        $this->tag_filter = ['scheduler', 'planning', 'unknown'];
    }

    public function boot()
    {
        $this->refreshCurrentTime();
        $this->refreshCurrentFamily();
    }

    #[Computed]
    public function transactions()
    {
        return app(GetsTransactions::class)->getTransactionsByMonthByFamily(
            $this->current_family,
            $this->current_time->month,
            $this->current_time->year,
        )->sortByDesc('payment_date');
    }

    /**
     * {@see self::transactions()} narrowed down by the toggle-button filters in the
     * "Options" menu below: account type and status are single-valued (a transaction must
     * match one of the checked options), while tags are additive - a transaction passes as
     * soon as any one of its tags is checked, "Unknown" standing in for having no
     * scheduler/planning tag at all.
     */
    #[Computed]
    public function filteredTransactions()
    {
        return $this->transactions->filter(function ($transaction) {
            if (! in_array($transaction->account->type->value, $this->account_type_filter)) {
                return false;
            }

            if (! in_array($transaction->status->value, $this->status_filter)) {
                return false;
            }

            $has_scheduler_tag = $transaction->scheduled_transactions->isNotEmpty();
            $has_planning_tag = $transaction->planned_transactions->isNotEmpty();

            if (! $has_scheduler_tag && ! $has_planning_tag) {
                return in_array('unknown', $this->tag_filter);
            }

            $matches_scheduler = $has_scheduler_tag && in_array('scheduler', $this->tag_filter);
            $matches_planning = $has_planning_tag && in_array('planning', $this->tag_filter);

            return $matches_scheduler || $matches_planning;
        });
    }

    /**
     * Flips one value of a filter array (account_type_filter, status_filter or tag_filter) on
     * or off - the switches in the Options menu below each drive one value of one of these
     * arrays rather than binding to it directly, since a value can't own its own boolean
     * property without duplicating the filter arrays {@see self::filteredTransactions()}
     * already relies on.
     */
    public function toggleFilterOption(string $property, string $value): void
    {
        $filter = $this->{$property};

        $this->{$property} = in_array($value, $filter)
            ? array_values(array_diff($filter, [$value]))
            : [...$filter, $value];
    }

    /**
     * The transaction currently selected for one of the row-action modals below.
     * Resolved against the already-loaded {@see self::transactions()} collection, so
     * opening a modal never issues an extra query.
     */
    #[Computed]
    public function selectedTransaction()
    {
        return $this->transactions->firstWhere('id', $this->selected_transaction_id);
    }

    /**
     * Point one of the page-level modals at a transaction and reveal it. The modals
     * are islands (see the Blade below) so this only re-renders the targeted modal,
     * not the whole transactions table.
     */
    public function openModal(string $name, int $transaction_id): void
    {
        $this->selected_transaction_id = $transaction_id;

        $this->skipRender();
        $this->renderIsland(name: $name, mount: true);

        Flux::modal($name)->show();
    }
}; ?>

<main
    x-data="{
        preserveScrollAfterRowAction(event) {
            if (!event.target.closest('[data-flux-menu-item]')) return;
            let y = window.scrollY;
            let restore = () => { if (window.scrollY !== y) window.scrollTo(0, y); };
            for (let ms = 0; ms <= 400; ms += 50) setTimeout(restore, ms);
        },
    }"
    x-on:click.capture="preserveScrollAfterRowAction($event)"
    class="grid grid-cols-12 gap-4"
>
    <section class="col-span-12 grid md:grid-cols-2 gap-2">
        <flux:text class="col-span-2" size="lg" variant="strong">
            {{ __('Add Transactions') }}
        </flux:text>
        <flux:button class="col-span-2 md:col-span-1" icon:trailing="plus" :href="route('transactions.add')" wire:navigate>
            {{ __('Single Transaction') }}
        </flux:button>
        <flux:button class="col-span-2 md:col-span-1" icon:trailing="archive-box" :href="route('transactions.import')" wire:navigate>
            {{ __('Import Transactions') }}
        </flux:button>
    </section>
    <section class="col-span-12 md:flex flex-col md:flex-row gap-2 min-h-8">
        <div class="md:flex-1 mb-4 md:mb-0 flex items-center gap-1">
            <flux:text size="lg" variant="strong">
                {{ __('Your recent transactions') }}
            </flux:text>
            <x-about.help topic="transactions" />
        </div>
        <flux:dropdown class="h-8 flex-1 md:flex-none">
            <flux:button class="w-full" size="sm" icon="adjustments-horizontal" icon:variant="micro" icon:class="text-zinc-400" icon-trailing="chevron-down" icon-trailing:variant="micro" icon-trailing:class="text-zinc-400">
                {{ __('Options') }}
            </flux:button>
            <flux:popover class="flex flex-col gap-4">
                <div class="flex flex-col gap-2">
                    <flux:text size="sm" variant="subtle">{{ __('Account Type') }}</flux:text>
                    <flux:field variant="inline">
                        <flux:label>{{ __('Debit') }}</flux:label>
                        <flux:switch :checked="in_array(AccountTypes::CURRENCY_ACCOUNT->value, $account_type_filter)" wire:click="toggleFilterOption('account_type_filter', '{{ AccountTypes::CURRENCY_ACCOUNT->value }}')" />
                    </flux:field>
                    <flux:field variant="inline">
                        <flux:label>{{ __('Credit') }}</flux:label>
                        <flux:switch :checked="in_array(AccountTypes::CREDIT_CARD->value, $account_type_filter)" wire:click="toggleFilterOption('account_type_filter', '{{ AccountTypes::CREDIT_CARD->value }}')" />
                    </flux:field>
                </div>
                <flux:separator variant="subtle" />
                <div class="flex flex-col gap-2">
                    <flux:text size="sm" variant="subtle">{{ __('Tags') }}</flux:text>
                    <flux:field variant="inline">
                        <flux:label>{{ __('Scheduler') }}</flux:label>
                        <flux:switch :checked="in_array('scheduler', $tag_filter)" wire:click="toggleFilterOption('tag_filter', 'scheduler')" />
                    </flux:field>
                    <flux:field variant="inline">
                        <flux:label>{{ __('Planning') }}</flux:label>
                        <flux:switch :checked="in_array('planning', $tag_filter)" wire:click="toggleFilterOption('tag_filter', 'planning')" />
                    </flux:field>
                    <flux:field variant="inline">
                        <flux:label>{{ __('Unknown') }}</flux:label>
                        <flux:switch :checked="in_array('unknown', $tag_filter)" wire:click="toggleFilterOption('tag_filter', 'unknown')" />
                    </flux:field>
                </div>
                <flux:separator variant="subtle" />
                <div class="flex flex-col gap-2">
                    <flux:text size="sm" variant="subtle">{{ __('Status') }}</flux:text>
                    @foreach (TransactionStatuses::cases() as $status)
                    <flux:field variant="inline">
                        <flux:label>{{ __("transaction_statuses.{$status->value}") }}</flux:label>
                        <flux:switch :checked="in_array($status->value, $status_filter)" wire:click="toggleFilterOption('status_filter', '{{ $status->value }}')" />
                    </flux:field>
                    @endforeach
                </div>
                <flux:separator variant="subtle" />
                <flux:button class="justify-start -m-2 px-2!" variant="subtle" size="sm" wire:click="refreshCurrentTime(true)" wire:loading.attr="disabled">
                    {{ __('Go to current month') }}
                </flux:button>
            </flux:popover>
        </flux:dropdown>
        <div class="h-8 flex-1 md:flex-none">
            <flux:badge class="w-full flex items-center justify-center gap-2 h-full">
                <button wire:loading.attr="disabled" class="cursor-pointer rounded-full hover:bg-gray-200 dark:hover:bg-neutral-600" wire:click="decrementMonth">
                    <flux:icon.chevron-left variant="mini" />
                </button>
                <span wire:loading.remove wire:target="decrementMonth, incrementMonth, refreshCurrentTime">{{ $this->current_time->isoFormat('MMM YY') }}</span>
                <flux:icon icon="loading" variant="mini" wire:loading wire:target="decrementMonth, incrementMonth, refreshCurrentTime" />
                <button wire:loading.attr="disabled" class="cursor-pointer rounded-full hover:bg-gray-200 dark:hover:bg-neutral-600" wire:click="incrementMonth">
                    <flux:icon.chevron-right variant="mini" />
                </button>
            </flux:badge>
        </div>
    </section>
    <flux:skeleton.group class="col-span-12" animate="shimmer" wire:loading wire:target="decrementMonth, incrementMonth, refreshCurrentTime">
        <flux:table>
            <flux:table.columns sticky class="bg-white dark:bg-neutral-800">
                <flux:table.column>{{ __('Description') }}</flux:table.column>
                <flux:table.column>{{ __('Date') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column>{{ __('Tag') }}</flux:table.column>
                <flux:table.column>{{ __('Account Type') }}</flux:table.column>
                <flux:table.column>{{ __('Amount') }}</flux:table.column>
                <flux:table.column width="0"></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach(range(1, 5) as $index)
                <flux:table.row wire:key="transaction-skeleton-{{ $index }}">
                    <flux:table.cell class="w-4/12"><flux:skeleton.line /></flux:table.cell>
                    <flux:table.cell class="w-2/12"><flux:skeleton.line /></flux:table.cell>
                    <flux:table.cell class="w-2/12"><flux:skeleton.line /></flux:table.cell>
                    <flux:table.cell class="w-1/12"><flux:skeleton.line /></flux:table.cell>
                    <flux:table.cell class="w-1/12"><flux:skeleton.line /></flux:table.cell>
                    <flux:table.cell class="w-2/12"><flux:skeleton.line /></flux:table.cell>
                    <flux:table.cell class="w-1/12"><flux:skeleton.line /></flux:table.cell>
                </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    </flux:skeleton.group>
    @if ($this->filteredTransactions->isEmpty())
    <section wire:loading.remove class="col-span-12 rounded-xl border border-neutral-200 bg-white p-8 text-center dark:border-neutral-700 dark:bg-neutral-800">
        <flux:text size="lg" variant="strong" class="text-gray-500">
            {{ $this->transactions->isEmpty() ? __('No transactions found for this month.') : __('No transactions match the selected filters.') }}
        </flux:text>
    </section>
    @else
    <section wire:loading.remove class="col-span-12">
        <flux:table>
            <flux:table.columns sticky class="bg-white dark:bg-neutral-800">
                <flux:table.column sticky>{{ __('Description') }}</flux:table.column>
                <flux:table.column sticky sortable sorted direction="desc">{{ __('Date') }}</flux:table.column>
                <flux:table.column sticky>{{ __('Status') }}</flux:table.column>
                <flux:table.column sticky>{{ __('Tag') }}</flux:table.column>
                <flux:table.column sticky>{{ __('Account Type') }}</flux:table.column>
                <flux:table.column sticky sortable>{{ __('Amount') }}</flux:table.column>
                <flux:table.column sticky width="0"></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach($this->filteredTransactions as $transaction)
                <flux:table.row>
                    <flux:table.cell>{{ $transaction->description }}</flux:table.cell>
                    <flux:table.cell>{{ $transaction->payment_date->isoFormat('MMM D, YYYY') }}</flux:table.cell>
                    <flux:table.cell>
                        @if(in_array($transaction->status, [TransactionStatuses::PAID, TransactionStatuses::RECEIVED]))
                        <flux:badge color="green" size="sm" inset="top bottom">{{ __("transaction_statuses.{$transaction->status->value}") }}</flux:badge>
                        @else
                        <flux:badge size="sm" inset="top bottom">{{ __("transaction_statuses.{$transaction->status->value}") }}</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell>
                        <div class="flex flex-wrap items-center gap-1">
                            @if($transaction->scheduled_transactions->isNotEmpty())
                            <flux:badge color="blue" size="sm" inset="top bottom">{{ __('Scheduler') }}</flux:badge>
                            @endif
                            @if($transaction->planned_transactions->isNotEmpty())
                            <flux:badge color="purple" size="sm" inset="top bottom">{{ __('Planning') }}</flux:badge>
                            @endif
                        </div>
                    </flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" inset="top bottom">
                            {{ $transaction->account->type === AccountTypes::CREDIT_CARD ? __('Credit') : __('Debit') }}
                        </flux:badge>
                    </flux:table.cell>
                    <flux:table.cell variant="strong">R${{ money($transaction->amount) }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:dropdown>
                            <flux:button size="xs" icon:trailing="chevron-down">{{ __('Actions') }}</flux:button>
                            <flux:menu>
                                <flux:menu.item icon="pencil" :href="route('transactions.edit', $transaction->id)" wire:navigate>
                                    {{ __('Edit') }}
                                </flux:menu.item>
                                <flux:menu.group heading="{{ __('Scheduler') }}">
                                    <flux:menu.item icon="tag" wire:click="openModal('sync-scheduler', {{ $transaction->id }})">
                                        {{ __('Sync with scheduler') }}
                                    </flux:menu.item>
                                    <flux:menu.item icon="calculator" wire:click="openModal('vinculate-scheduler-value', {{ $transaction->id }})">
                                        {{ __('Adjust scheduler value') }}
                                    </flux:menu.item>
                                </flux:menu.group>
                                <flux:menu.group heading="{{ __('Planning') }}">
                                    <flux:menu.item icon="bookmark" wire:click="openModal('sync-planning', {{ $transaction->id }})">
                                        {{ __('Sync with planning') }}
                                    </flux:menu.item>
                                    <flux:menu.item icon="chart-pie" wire:click="openModal('vinculate-planning-value', {{ $transaction->id }})">
                                        {{ __('Adjust planning value') }}
                                    </flux:menu.item>
                                </flux:menu.group>
                                <flux:menu.group heading="{{ __('Split Transaction') }}">
                                    <flux:menu.item wire:click="openModal('split-into-two', {{ $transaction->id }})">
                                        {{ __('Split into two transactions') }}
                                    </flux:menu.item>
                                    <flux:menu.item>
                                        <flux:text variant="subtle">{{ __('Split into multiple transactions') }}</flux:text>
                                    </flux:menu.item>
                                </flux:menu.group>
                            </flux:menu>
                        </flux:dropdown>
                    </flux:table.cell>
                </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    </section>
    @endif

    {{--
        These five modals are shared by every row above: only one is ever open at a
        time, driven by $selected_transaction_id. Each body is an island rendered on
        demand by openModal() (see the PHP class above), so opening one costs a single
        island-scoped request instead of re-rendering the whole table. See
        docs/performance-backlog.md for related follow-up work.
    --}}
    <flux:modal name="split-into-two">
        @island(name: 'split-into-two', skip: true)
        @if ($this->selectedTransaction)
        <div class="space-y-6">
            <livewire:transactions.split-into-two
                :transaction="$this->selectedTransaction"
                @transaction-splited="$refresh" />
        </div>
        @endif
        @endisland
    </flux:modal>
    <flux:modal name="sync-scheduler" class="md:w-96">
        @island(name: 'sync-scheduler', skip: true)
        @if ($this->selectedTransaction)
        <livewire:transactions.sync-scheduler
            :transaction="$this->selectedTransaction"
            :family="$this->current_family"
            @transaction-synced="$refresh" />
        @endif
        @endisland
    </flux:modal>
    <flux:modal name="vinculate-scheduler-value" class="md:w-96">
        @island(name: 'vinculate-scheduler-value', skip: true)
        @if ($this->selectedTransaction)
        <livewire:transactions.vinculate-scheduler-value
            :transaction="$this->selectedTransaction"
            :family="$this->current_family"
            @scheduled-transaction-value-adjusted="$refresh" />
        @endif
        @endisland
    </flux:modal>
    <flux:modal name="sync-planning" class="md:w-96">
        @island(name: 'sync-planning', skip: true)
        @if ($this->selectedTransaction)
        <livewire:transactions.sync-planning
            :transaction="$this->selectedTransaction"
            :family="$this->current_family"
            @planning-synced="$refresh" />
        @endif
        @endisland
    </flux:modal>
    <flux:modal name="vinculate-planning-value" class="md:w-96">
        @island(name: 'vinculate-planning-value', skip: true)
        @if ($this->selectedTransaction)
        <livewire:transactions.vinculate-planning-value
            :transaction="$this->selectedTransaction"
            :family="$this->current_family"
            @planning-value-adjusted="$refresh" />
        @endif
        @endisland
    </flux:modal>
</main>
