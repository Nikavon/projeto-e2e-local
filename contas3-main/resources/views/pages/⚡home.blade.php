<?php

use App\Concerns\Live\WithCurrentFamily;
use App\Concerns\Live\WithCurrentTime;
use App\Concerns\Live\WithPlannedTransactionsIncludedInTotal;
use App\Concerns\Live\WithScheduledTransactionsIncludedInTotal;
use App\Contracts\GetsAmounts;
use App\Contracts\GetsPlannedTransactions;
use App\Contracts\GetsPlannedTransactionValues;
use App\Contracts\GetsScheduledTransactions;
use App\Contracts\GetsScheduledTransactionStatuses;
use App\Contracts\GetsScheduledTransactionValues;
use App\Contracts\GetsTransactions;
use App\Enums\ScheduledTransactionPaymentStatuses;
use App\Models\Transaction;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Home')] class extends Component
{
    use WithCurrentFamily, WithCurrentTime, WithPlannedTransactionsIncludedInTotal, WithScheduledTransactionsIncludedInTotal;

    public function boot()
    {
        $this->refreshCurrentTime();
        $this->refreshCurrentFamily();
    }

    private function previousMonthTime(): CarbonInterface
    {
        // *NoOverflow + a fresh copy() keeps January from wrapping to month 0 and from mutating
        // the shared current_time instance.
        return $this->current_time->copy()->subMonthNoOverflow();
    }

    /**
     * How many whole months the viewed month sits from the real current month: 0 for the
     * current month, negative for the past, positive for the future.
     */
    private function monthOffset(): int
    {
        return ($this->current_time->year - now()->year) * 12 + ($this->current_time->month - now()->month);
    }

    #[Computed]
    public function isCurrentMonth(): bool
    {
        return $this->monthOffset() === 0;
    }

    #[Computed]
    public function balance(): float
    {
        if (! $this->current_family) {
            return 0;
        }

        return app(GetsAmounts::class)
            ->getAmountOnMonthByFamily(
                $this->current_family,
                $this->current_time->month,
                $this->current_time->year,
                include_scheduled_transactions: $this->scheduled_transactions_included_in_total,
                include_planned_transactions: $this->planned_transactions_included_in_total,
            );
    }

    #[Computed]
    public function previousBalance(): float
    {
        if (! $this->current_family) {
            return 0;
        }

        $previous = $this->previousMonthTime();

        return app(GetsAmounts::class)
            ->getAmountOnMonthByFamily(
                $this->current_family,
                $previous->month,
                $previous->year,
                include_scheduled_transactions: $this->scheduled_transactions_included_in_total,
                include_planned_transactions: $this->planned_transactions_included_in_total,
            );
    }

    #[Computed]
    public function incomeByOrigin(): array
    {
        if (! $this->current_family) {
            return ['scheduled' => 0.0, 'planned' => 0.0, 'unknown' => 0.0];
        }

        return app(GetsAmounts::class)->getTotalEntriesAmountByOrigin(
            $this->current_family,
            $this->current_time->month,
            $this->current_time->year,
            include_scheduled_transactions: $this->scheduled_transactions_included_in_total,
            include_planned_transactions: $this->planned_transactions_included_in_total,
        );
    }

    #[Computed]
    public function outcomeByOrigin(): array
    {
        if (! $this->current_family) {
            return ['scheduled' => 0.0, 'planned' => 0.0, 'unknown' => 0.0];
        }

        return app(GetsAmounts::class)->getTotalExitsAmountByOrigin(
            $this->current_family,
            $this->current_time->month,
            $this->current_time->year,
            include_scheduled_transactions: $this->scheduled_transactions_included_in_total,
            include_planned_transactions: $this->planned_transactions_included_in_total,
        );
    }

    private function income(): float
    {
        return array_sum($this->incomeByOrigin);
    }

    private function outcome(): float
    {
        return array_sum($this->outcomeByOrigin);
    }

    #[Computed]
    public function previousIncome(): float
    {
        if (! $this->current_family) {
            return 0;
        }

        $previous = $this->previousMonthTime();

        return app(GetsAmounts::class)->getTotalEntriesAmount(
            $this->current_family,
            $previous->month,
            $previous->year,
            include_scheduled_transactions: $this->scheduled_transactions_included_in_total,
            include_planned_transactions: $this->planned_transactions_included_in_total,
        );
    }

    #[Computed]
    public function previousOutcome(): float
    {
        if (! $this->current_family) {
            return 0;
        }

        $previous = $this->previousMonthTime();

        return app(GetsAmounts::class)->getTotalExitsAmount(
            $this->current_family,
            $previous->month,
            $previous->year,
            include_scheduled_transactions: $this->scheduled_transactions_included_in_total,
            include_planned_transactions: $this->planned_transactions_included_in_total,
        );
    }

    #[Computed]
    public function previousMonthLabel(): string
    {
        return $this->previousMonthTime()->isoFormat('MMM');
    }

    #[Computed]
    public function savedRate(): float
    {
        return $this->income() != 0.0 ? ($this->balance / $this->income()) * 100 : 0.0;
    }

    #[Computed]
    public function previousSavedRate(): float
    {
        return $this->previousIncome != 0.0 ? ($this->previousBalance / $this->previousIncome) * 100 : 0.0;
    }

    /**
     * The relative change from $previous to $current, as a percentage, unless $unit is 'pt' -
     * used for the saved rate, where the meaningful comparison is the raw point difference (e.g.
     * 26% -> 30% is "+4 pts", not "+15.4%").
     *
     * @return array{icon: string, sign: string, value: float, good: bool}
     */
    private function delta(float $current, float $previous, bool $good_when_up, string $unit = 'pct'): array
    {
        $raw = $unit === 'pt' ? ($current - $previous) : ($previous == 0.0 ? 0.0 : (($current / $previous) - 1) * 100);
        $up = $raw >= 0;

        return [
            'icon' => $up ? 'chevron-up' : 'chevron-down',
            'sign' => $up ? '+' : '-',
            'value' => abs($raw),
            'unit' => $unit === 'pt' ? __('pts') : '%',
            'good' => $up === $good_when_up,
        ];
    }

    /**
     * @return array<int, array{label: string, value: string, positive: ?bool, delta: array}>
     */
    #[Computed]
    public function summaryCards(): array
    {
        return [
            [
                'label' => __('Balance for the month'),
                'value' => 'R$ '.money($this->balance),
                'positive' => $this->balance >= 0,
                'delta' => $this->delta($this->balance, $this->previousBalance, true),
            ],
            [
                'label' => __('Income'),
                'value' => 'R$ '.money($this->income()),
                'positive' => null,
                'delta' => $this->delta($this->income(), $this->previousIncome, true),
            ],
            [
                'label' => __('Outcome'),
                'value' => 'R$ '.money(abs($this->outcome())),
                'positive' => null,
                'delta' => $this->delta($this->outcome(), $this->previousOutcome, false),
            ],
            [
                'label' => __('Saved of what came in'),
                'value' => number_format($this->savedRate, 1).'%',
                'positive' => null,
                'delta' => $this->delta($this->savedRate, $this->previousSavedRate, true, 'pt'),
            ],
        ];
    }

    #[Computed]
    public function coverageLabel(): string
    {
        $offset = $this->monthOffset();
        $from = $this->current_time->copy()->startOfMonth()->isoFormat('MMM D');
        $to = $this->current_time->copy()->endOfMonth()->format('j');

        if ($offset < 0) {
            return __(':from–:to, all actual', ['from' => $from, 'to' => $to]);
        }

        if ($offset > 0) {
            return __('Every day projected from schedulers and plannings');
        }

        $today = now()->day;
        $days_in_month = $this->current_time->daysInMonth;

        if ($today >= $days_in_month) {
            return __(':from–:to, all actual', ['from' => $from, 'to' => $to]);
        }

        return __(':from–:today actual, :tomorrow–:to projected from schedulers and plannings', [
            'from' => $from,
            'today' => $today,
            'tomorrow' => $today + 1,
            'to' => $to,
        ]);
    }

    /**
     * How far the month has elapsed, as a percentage - 100 for a past month, 0 for a future one,
     * and today's actual position within the current month. Drives the scheduler timeline's
     * "elapsed so far" track and today marker.
     */
    #[Computed]
    public function elapsedMonthPct(): float
    {
        $offset = $this->monthOffset();

        if ($offset < 0) {
            return 100.0;
        }

        if ($offset > 0) {
            return 0.0;
        }

        return (now()->day / $this->current_time->daysInMonth) * 100;
    }

    /**
     * @return Collection<int, array{start: CarbonInterface, end: CarbonInterface, income: float, outcome: float}>
     */
    #[Computed]
    public function weeksData(): Collection
    {
        if (! $this->current_family) {
            return collect();
        }

        return app(GetsAmounts::class)->getEntriesAndExitsAmountByWeekOfMonthByFamily(
            $this->current_family,
            $this->current_time->month,
            $this->current_time->year,
            include_scheduled_transactions: $this->scheduled_transactions_included_in_total,
            include_planned_transactions: $this->planned_transactions_included_in_total,
        );
    }

    /**
     * @return array<int, array{label: string, income: float, outcome: float, income_pct: float, outcome_pct: float, projected: bool}>
     */
    #[Computed]
    public function weeklyBars(): array
    {
        $weeks = $this->weeksData;

        $max = 1.0;
        foreach ($weeks as $week) {
            $max = max($max, abs($week['income']), abs($week['outcome']));
        }

        $today = now()->startOfDay();

        return $weeks->map(fn (array $week) => [
            'label' => $week['start']->day === $week['end']->day
                ? $week['start']->isoFormat('MMM D')
                : $week['start']->isoFormat('MMM D').'–'.$week['end']->format('j'),
            'income' => $week['income'],
            'outcome' => $week['outcome'],
            'income_pct' => min(100, (abs($week['income']) / $max) * 100),
            'outcome_pct' => min(100, (abs($week['outcome']) / $max) * 100),
            'projected' => $week['start']->copy()->startOfDay()->greaterThan($today),
        ])->values()->all();
    }

    /**
     * @return array<int, array{label: string, net: float, income: float, outcome: float}>
     */
    #[Computed]
    public function originTiles(): array
    {
        $labels = [
            'scheduled' => __('Scheduled · committed through schedulers'),
            'planned' => __('Planned · committed through plannings'),
            'unknown' => __('Unknown · covered by neither'),
        ];
        $income = $this->incomeByOrigin;
        $outcome = $this->outcomeByOrigin;

        return collect($labels)->map(fn (string $label, string $origin) => [
            'label' => $label,
            'net' => $income[$origin] + $outcome[$origin],
            'income' => $income[$origin],
            'outcome' => $outcome[$origin],
        ])->values()->all();
    }

    #[Computed]
    public function amountByData(): array
    {
        if (! $this->current_family) {
            return [];
        }

        return app(GetsAmounts::class)->getAmountByDayOfMonthByFamily(
            $this->current_family,
            $this->current_time->month,
            $this->current_time->year,
            include_scheduled_transactions: $this->scheduled_transactions_included_in_total,
            include_planned_transactions: $this->planned_transactions_included_in_total,
        )->toArray();
    }

    #[Computed]
    public function balanceRange(): string
    {
        $data = $this->amountByData;

        if (empty($data)) {
            return '';
        }

        return __('R$ 0,00 on :from → R$ :amount on :to', [
            'from' => $this->current_time->copy()->startOfMonth()->isoFormat('MMM D'),
            'amount' => money(end($data)['amount']),
            'to' => $this->current_time->copy()->endOfMonth()->isoFormat('MMM D'),
        ]);
    }

    /**
     * @return array{rows: array, total: float, count: int}
     */
    #[Computed]
    public function accountOutcomes(): array
    {
        if (! $this->current_family) {
            return ['rows' => [], 'total' => 0.0, 'count' => 0];
        }

        $amounts = app(GetsAmounts::class)->getExitsAmountByAccountByMonthByFamily(
            $this->current_family,
            $this->current_time->month,
            $this->current_time->year,
        );
        $total = array_sum($amounts);

        $rows = $this->current_family->accounts->map(fn ($account) => [
            'id' => $account->id,
            'name' => $account->name,
            'meta' => __("account_types.{$account->type->value}"),
            'value' => $amounts[$account->id] ?? 0.0,
            'share_pct' => $total != 0.0 ? (abs($amounts[$account->id] ?? 0.0) / abs($total)) * 100 : 0.0,
        ])->sortByDesc(fn (array $row) => abs($row['value']))->values()->all();

        return ['rows' => $rows, 'total' => $total, 'count' => count($rows)];
    }

    #[Computed]
    public function scheduledTransactions(): Collection
    {
        if (! $this->current_family) {
            return collect();
        }

        return app(GetsScheduledTransactions::class)->getScheduledTransactionsByMonthByFamily(
            $this->current_family,
            $this->current_time->month,
            $this->current_time->year,
        );
    }

    /**
     * @return array{due: float, overdue: float}
     */
    #[Computed]
    public function schedulerSummary(): array
    {
        $due = 0.0;
        $overdue = 0.0;

        foreach ($this->scheduledTransactions as $scheduled_transaction) {
            $status = $this->calculateScheduledTransactionPaymentStatus($scheduled_transaction);

            if ($status === ScheduledTransactionPaymentStatuses::PENDING) {
                $due += abs($this->calculateScheduledTransactionBalance($scheduled_transaction));
            } elseif ($status === ScheduledTransactionPaymentStatuses::OVERDUE) {
                $overdue += abs($this->calculateScheduledTransactionBalance($scheduled_transaction));
            }
        }

        return ['due' => $due, 'overdue' => $overdue];
    }

    public function calculateScheduledTransactionPaymentStatus($scheduled_transaction): ScheduledTransactionPaymentStatuses
    {
        return app(GetsScheduledTransactionStatuses::class)->getPaymentStatus($scheduled_transaction, $this->current_time->month, $this->current_time->year, now());
    }

    public function calculateScheduledTransactionFinalValue($scheduled_transaction): float
    {
        return app(GetsScheduledTransactionValues::class)->getScheduledTransactionFinalValue($scheduled_transaction);
    }

    public function calculateScheduledTransactionBalance($scheduled_transaction): float
    {
        return app(GetsScheduledTransactionValues::class)->getScheduledTransactionBalance($scheduled_transaction);
    }

    /**
     * Where a scheduler's status dot belongs on its month timeline, and the tooltip describing
     * it: the day it was actually paid/received when known, otherwise its expected day.
     *
     * @return array{dot_pct: float, title: string}
     */
    public function calculateScheduledTransactionTimeline($scheduled_transaction): array
    {
        $days_in_month = $this->current_time->daysInMonth;
        $expected_day = min($scheduled_transaction->expected_date->day, $days_in_month);
        $status = $this->calculateScheduledTransactionPaymentStatus($scheduled_transaction);
        $actual_date = app(GetsScheduledTransactionValues::class)->getScheduledTransactionActualDate($scheduled_transaction);

        $is_actual_date_this_month = $actual_date
            && $actual_date->month === $this->current_time->month
            && $actual_date->year === $this->current_time->year;

        $dot_day = $is_actual_date_this_month ? $actual_date->day : $expected_day;
        $expected_label = $this->current_time->copy()->day($expected_day)->isoFormat('MMM D');

        $title = match ($status) {
            ScheduledTransactionPaymentStatuses::PAID => $is_actual_date_this_month
                ? __('Paid on :date', ['date' => $actual_date->isoFormat('MMM D')])
                : __('Paid'),
            ScheduledTransactionPaymentStatuses::OVERDUE => __('Overdue since :date', ['date' => $expected_label]),
            ScheduledTransactionPaymentStatuses::PENDING => __('Pending, due :date', ['date' => $expected_label]),
        };

        return [
            'dot_pct' => ($dot_day / $days_in_month) * 100,
            'title' => $title,
        ];
    }

    #[Computed]
    public function plannedTransactions(): Collection
    {
        if (! $this->current_family) {
            return collect();
        }

        return app(GetsPlannedTransactions::class)->getPlannedTransactionsByMonthByFamily(
            $this->current_family,
            $this->current_time->month,
            $this->current_time->year,
        );
    }

    public function calculatePlannedTransactionFinalValue($planned_transaction): float
    {
        return app(GetsPlannedTransactionValues::class)->getPlannedTransactionFinalValue($planned_transaction);
    }

    public function calculatePlannedTransactionBalance($planned_transaction): float
    {
        return app(GetsPlannedTransactionValues::class)->getPlannedTransactionBalance($planned_transaction);
    }

    /**
     * How much of a planning's monthly budget has actually been spent (or received), as a
     * badge/progress-ready shape.
     *
     * @return array{planned: float, actual: float, pct: float, over: bool, badge: string, badge_color: string}
     */
    public function calculatePlanningProgress($planned_transaction): array
    {
        $planned = abs($planned_transaction->expected_amount);
        $actual = abs(app(GetsPlannedTransactionValues::class)->getPlannedTransactionActualValue($planned_transaction));
        $over = $actual > $planned;

        return [
            'planned' => $planned,
            'actual' => $actual,
            'pct' => $planned != 0.0 ? min(100, ($actual / $planned) * 100) : 0.0,
            'over' => $over,
            'badge' => $over
                ? __('Over by R$ :amount', ['amount' => money($actual - $planned)])
                : __('R$ :amount left', ['amount' => money($planned - $actual)]),
            'badge_color' => $over ? 'red' : 'green',
        ];
    }

    private function transactionRow(Transaction $transaction): array
    {
        return [
            'description' => $transaction->description,
            'date' => ($transaction->debit_date ?? $transaction->payment_date)?->isoFormat('MMM D'),
            'account' => $transaction->account->name,
            'amount' => $transaction->amount,
        ];
    }

    /**
     * @return array<int, array{description: string, date: string, account: string, amount: float}>
     */
    #[Computed]
    public function topOutcomes(): array
    {
        if (! $this->current_family) {
            return [];
        }

        return app(GetsTransactions::class)
            ->getBiggestExitsTransactionsByMonthByFamily($this->current_family, $this->current_time->month, $this->current_time->year, limit: 5)
            ->map(fn (Transaction $transaction) => $this->transactionRow($transaction))
            ->all();
    }

    /**
     * @return array<int, array{description: string, date: string, account: string, amount: float}>
     */
    #[Computed]
    public function topIncomes(): array
    {
        if (! $this->current_family) {
            return [];
        }

        return app(GetsTransactions::class)
            ->getBiggestEntriesTransactionsByMonthByFamily($this->current_family, $this->current_time->month, $this->current_time->year, limit: 5)
            ->map(fn (Transaction $transaction) => $this->transactionRow($transaction))
            ->all();
    }
}; ?>

<main class="grid grid-cols-12 gap-4">
    <section class="col-span-12 relative h-32 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
        <div>
            <img src="{{ Vite::asset('resources/images/omid-armin-8Nppe0yLmn8-unsplash.jpg') }}" alt="Person holding fan of 100 US dollar bill" class="absolute inset-0 size-full object-cover" />
            <!-- Photo by <a href="https://unsplash.com/@itsomidarmin?utm_source=unsplash&utm_medium=referral&utm_content=creditCopyText">omid armin</a> on <a href="https://unsplash.com/photos/person-holding-fan-of-100-us-dollar-bill-8Nppe0yLmn8?utm_source=unsplash&utm_medium=referral&utm_content=creditCopyText">Unsplash</a> -->
        </div>
        <div class="absolute inset-0 bg-linear-to-t from-white/80 to-transparent dark:from-neutral-900/80"></div>
        <div class="absolute inset-x-0 bottom-0 flex items-end gap-2 p-4">
            <flux:text size="xl">{{ __('Welcome back, :name!', ['name' => auth()->user()->name]) }}</flux:text>
            <flux:text size="sm" variant="subtle">{{ $this->coverageLabel }}</flux:text>
        </div>
    </section>

    <div class="col-span-12 md:flex flex-col md:flex-row items-center gap-2 min-h-8">
        <div class="flex items-center gap-1 mb-4 md:mb-0">
            <flux:text size="lg" variant="strong">
                {{ __('Your month at a glance') }}
            </flux:text>
            <x-about.help topic="home" />
        </div>
        <div class="flex-1"></div>
        <flux:dropdown class="h-8 flex-1 md:flex-none">
            <flux:button class="w-full" size="sm" icon="adjustments-horizontal" icon:variant="micro" icon:class="text-zinc-400" icon-trailing="chevron-down" icon-trailing:variant="micro" icon-trailing:class="text-zinc-400">
                {{ __('Options') }}
            </flux:button>
            <flux:popover class="flex flex-col gap-4">
                <flux:field variant="inline">
                    <flux:label>{{ __('Include schedulers in totals') }}</flux:label>
                    <flux:switch wire:model.live="scheduled_transactions_included_in_total" />
                </flux:field>
                <flux:field variant="inline">
                    <flux:label>{{ __('Include plannings in totals') }}</flux:label>
                    <flux:switch wire:model.live="planned_transactions_included_in_total" />
                </flux:field>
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
    </div>

    @foreach ($this->summaryCards as $card)
        <section class="col-span-6 md:col-span-3">
            <div class="flex h-full flex-col gap-1 rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
                <flux:text size="sm" variant="subtle">{{ $card['label'] }}</flux:text>
                <flux:text
                    size="2xl"
                    variant="strong"
                    :class="$card['positive'] === null ? '' : ($card['positive'] ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400')"
                >
                    {{ $card['value'] }}
                </flux:text>
                <div class="flex-1"></div>
                <div @class([
                    'flex items-center gap-1 text-sm tabular-nums',
                    'text-green-600 dark:text-green-400' => $card['delta']['good'],
                    'text-red-600 dark:text-red-400' => ! $card['delta']['good'],
                ])>
                    <flux:icon :icon="$card['delta']['icon']" variant="micro" />
                    <span>{{ $card['delta']['sign'] }}{{ number_format($card['delta']['value'], 1) }}{{ $card['delta']['unit'] }} {{ __('vs :month', ['month' => $this->previousMonthLabel]) }}</span>
                </div>
            </div>
        </section>
    @endforeach

    <section class="col-span-12">
        <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
            <div class="mb-5 flex items-center gap-4">
                <flux:text size="lg" variant="strong">{{ __('Income and outcome by week') }}</flux:text>
                <div class="flex-1"></div>
                <div class="flex items-center gap-2 text-sm text-neutral-600 dark:text-neutral-300">
                    <span class="size-2.5 rounded-xs bg-green-500"></span>
                    {{ __('Income') }}
                </div>
                <div class="flex items-center gap-2 text-sm text-neutral-600 dark:text-neutral-300">
                    <span class="size-2.5 rounded-xs bg-red-500"></span>
                    {{ __('Outcome') }}
                </div>
                <div class="flex items-center gap-2 text-sm text-neutral-500 dark:text-neutral-400">
                    <span class="size-2.5 rounded-xs border border-dashed border-neutral-400"></span>
                    {{ __('Projected') }}
                </div>
            </div>

            <div class="flex items-end gap-2">
                @foreach ($this->weeklyBars as $index => $bar)
                    <div class="flex min-w-0 flex-1 flex-col items-center gap-2" wire:key="week-bar-{{ $index }}">
                        <div class="flex h-44 w-full items-end justify-center gap-1">
                            <div
                                class="w-2/5 max-w-5 rounded-t-sm {{ $bar['projected'] ? 'border border-dashed border-green-500 bg-transparent' : 'bg-green-500' }}"
                                style="height: {{ $bar['income_pct'] }}%"
                                title="{{ $bar['label'] }} {{ __('income') }}: R$ {{ money($bar['income']) }}"
                            ></div>
                            <div
                                class="w-2/5 max-w-5 rounded-t-sm {{ $bar['projected'] ? 'border border-dashed border-red-500 bg-transparent' : 'bg-red-500' }}"
                                style="height: {{ $bar['outcome_pct'] }}%"
                                title="{{ $bar['label'] }} {{ __('outcome') }}: R$ {{ money(abs($bar['outcome'])) }}"
                            ></div>
                        </div>
                        <span class="text-xs {{ $bar['projected'] ? 'text-neutral-400 dark:text-neutral-500' : 'text-neutral-600 dark:text-neutral-300' }}">{{ $bar['label'] }}</span>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 border-t border-neutral-100 pt-4 md:grid-cols-3 dark:border-neutral-700">
                @foreach ($this->originTiles as $tile)
                    <div class="grid gap-0.5">
                        <span class="text-xs tracking-wide text-neutral-500 dark:text-neutral-400">{{ $tile['label'] }}</span>
                        <span class="text-lg font-semibold tabular-nums {{ $tile['net'] >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                            R$ {{ money($tile['net']) }}
                        </span>
                        <span class="text-xs text-neutral-600 tabular-nums dark:text-neutral-300">
                            R$ {{ money($tile['income']) }} {{ __('in') }} · R$ {{ money(abs($tile['outcome'])) }} {{ __('out') }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="col-span-12">
        <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
            <div class="mb-2 flex items-baseline gap-2">
                <flux:text size="lg" variant="strong">{{ __('Balance across the month') }}</flux:text>
                <div class="flex-1"></div>
                <span class="text-sm text-neutral-600 tabular-nums dark:text-neutral-300">{{ $this->balanceRange }}</span>
            </div>
            <flux:chart class="aspect-16/4 w-full" :value="$this->amountByData">
                <flux:chart.viewport class="size-full">
                    <flux:chart.svg>
                        <defs>
                            <linearGradient class="text-pink-500 dark:text-pink-400" id="area-gradient-month-balance" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="currentColor" stop-opacity="0.5"/>
                                <stop offset="100%" stop-color="currentColor" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <flux:chart.area field="amount" fill="url(#area-gradient-month-balance)" />
                        <flux:chart.line field="amount" class="text-pink-500 dark:text-pink-400" />
                        <flux:chart.axis axis="x" field="date">
                            <flux:chart.axis.line />
                            <flux:chart.axis.tick />
                        </flux:chart.axis>
                        <flux:chart.axis axis="y" field="amount">
                            <flux:chart.axis.line />
                            <flux:chart.axis.tick />
                        </flux:chart.axis>
                        <flux:chart.cursor />
                    </flux:chart.svg>
                    <flux:chart.tooltip>
                        <flux:chart.tooltip.heading field="date" :format="['day' => 'numeric']" />
                        <flux:chart.tooltip.value field="amount" :format="['maximumFractionDigits' => 2]" label="R$" />
                    </flux:chart.tooltip>
                </flux:chart.viewport>
            </flux:chart>
        </div>
    </section>

    <section class="col-span-12">
        <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
            <div class="mb-4 flex items-baseline gap-2">
                <flux:text size="lg" variant="strong">{{ __('Outcome by account') }}</flux:text>
                <div class="flex-1"></div>
                <span class="text-sm text-neutral-600 tabular-nums dark:text-neutral-300">
                    {{ __('R$ :amount recorded across :count accounts', ['amount' => money(abs($this->accountOutcomes['total'])), 'count' => $this->accountOutcomes['count']]) }}
                </span>
            </div>
            <div class="grid gap-4 md:grid-cols-3">
                @foreach ($this->accountOutcomes['rows'] as $row)
                    <div class="grid gap-1.5" wire:key="account-outcome-{{ $row['id'] }}">
                        <div class="flex items-baseline gap-2">
                            <span class="text-sm font-medium text-neutral-800 dark:text-neutral-100">{{ $row['name'] }}</span>
                            <span class="text-xs text-neutral-500 dark:text-neutral-400">{{ $row['meta'] }}</span>
                            <div class="flex-1"></div>
                            <span class="text-sm text-neutral-600 tabular-nums dark:text-neutral-300">R$ {{ money(abs($row['value'])) }}</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <flux:progress class="flex-1" color="red" :value="$row['share_pct']" max="100" />
                            <span class="w-11 text-end text-xs text-neutral-500 tabular-nums dark:text-neutral-400">{{ number_format($row['share_pct'], 1) }}%</span>
                        </div>
                    </div>
                @endforeach
            </div>
            <flux:text class="mt-4" size="sm" variant="subtle">
                {{ __('Only recorded transactions. Schedulers and plannings belong to your family, not to an account, so they are not shown here.') }}
            </flux:text>
        </div>
    </section>

    <div class="col-span-12 flex flex-wrap items-center gap-2">
        <flux:text size="lg" variant="strong">
            {{ __('Schedulers') }}
        </flux:text>
        <x-about.help topic="schedulers" />
        <flux:badge color="{{ $this->scheduled_transactions_included_in_total ? 'green' : 'zinc' }}" size="sm">
            {{ $this->scheduled_transactions_included_in_total ? __('Included in totals') : __('Not included in totals') }}
        </flux:badge>
        <div class="flex-1"></div>
        <span class="text-sm text-neutral-600 tabular-nums dark:text-neutral-300">
            {{ __('R$ :due due before :date · R$ :overdue overdue', ['due' => money($this->schedulerSummary['due']), 'date' => $this->current_time->copy()->endOfMonth()->isoFormat('MMM D'), 'overdue' => money($this->schedulerSummary['overdue'])]) }}
        </span>
        <flux:button size="sm" icon:trailing="plus" :href="route('schedulers.add')" wire:navigate>
            {{ __('Add Scheduler') }}
        </flux:button>
    </div>

    <flux:skeleton.group class="col-span-12" animate="shimmer" wire:loading wire:target="decrementMonth, incrementMonth, refreshCurrentTime">
        <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
            @foreach(range(1, 4) as $index)
            <div class="flex items-center gap-3 py-3" wire:key="scheduled-transaction-skeleton-{{ $index }}">
                <flux:skeleton class="h-8 flex-1" />
                <flux:skeleton class="h-8 w-24" />
                <flux:skeleton class="h-2 flex-1" />
                <flux:skeleton class="h-6 w-20" />
                <flux:skeleton class="size-8" />
            </div>
            @endforeach
        </div>
    </flux:skeleton.group>

    <section class="col-span-12" wire:loading.remove wire:target="decrementMonth, incrementMonth, refreshCurrentTime">
        <div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
            <div style="min-width: 720px;">
                <div class="grid items-end gap-3 border-b border-neutral-100 pb-2 dark:border-neutral-700" style="grid-template-columns: minmax(0, 240px) 132px minmax(0, 1fr) 108px 32px;">
                    <span class="text-xs text-neutral-500 dark:text-neutral-400">{{ __('Description') }}</span>
                    <span class="text-end text-xs text-neutral-500 dark:text-neutral-400">{{ __('Expected') }}</span>
                    <div class="flex justify-between text-xs text-neutral-500 dark:text-neutral-400">
                        <span>1</span>
                        <span>10</span>
                        <span>20</span>
                        <span>{{ $this->current_time->daysInMonth }}</span>
                    </div>
                    <span class="text-xs text-neutral-500 dark:text-neutral-400">{{ __('Status') }}</span>
                    <span></span>
                </div>

                @foreach ($this->scheduledTransactions as $scheduled_transaction)
                    <div class="grid items-center gap-3 border-b border-neutral-100 py-3 dark:border-neutral-700" style="grid-template-columns: minmax(0, 240px) 132px minmax(0, 1fr) 108px 32px;" wire:key="scheduled-transaction-{{ $scheduled_transaction->id }}">
                        <div class="min-w-0" x-data="{ expanded: false }">
                            <button class="flex w-full min-w-0 items-center gap-2 cursor-pointer rounded-full hover:bg-gray-200 dark:hover:bg-neutral-600" @click="expanded = !expanded">
                                <flux:icon.chevron-up x-show="expanded" variant="mini" />
                                <flux:icon.chevron-down x-show="!expanded" variant="mini" />
                                <span class="truncate text-sm font-medium text-neutral-800 dark:text-neutral-100" title="{{ $scheduled_transaction->description }}">{{ $scheduled_transaction->description }}</span>
                                <flux:badge size="sm">{{ __("scheduled_transaction_type.{$scheduled_transaction->type->value}") }}</flux:badge>
                            </button>
                            <flux:text size="sm" variant="subtle">
                                {{ __('due :day · :day_name', ['day' => $scheduled_transaction->expected_date->format('d'), 'day_name' => $scheduled_transaction->expected_date->format('l')]) }}
                            </flux:text>
                            @php $scheduled_transaction_final_value = $this->calculateScheduledTransactionFinalValue($scheduled_transaction); @endphp
                            <div x-show="expanded" x-collapse>
                                <flux:text>{{ __('Description: :description', ['description' => $scheduled_transaction->description]) }}</flux:text>
                                <flux:text>{{ __('Original expected value: R$ :amount', ['amount' => money($scheduled_transaction->expected_amount)]) }}</flux:text>
                                <flux:text>{{ __('Final expected value: R$ :amount', ['amount' => money($scheduled_transaction_final_value)]) }}</flux:text>
                                <flux:text>{{ __('Current balance: R$ :amount', ['amount' => money($this->calculateScheduledTransactionBalance($scheduled_transaction))]) }}</flux:text>
                                <flux:text>{{ __('Short signature: :signature', ['signature' => $scheduled_transaction->shortSignature()]) }}</flux:text>
                            </div>
                        </div>
                        <span class="text-end text-sm tabular-nums {{ $scheduled_transaction_final_value >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                            R$ {{ money($scheduled_transaction_final_value) }}
                        </span>
                        @php
                        $payment_status = $this->calculateScheduledTransactionPaymentStatus($scheduled_transaction);
                        $timeline = $this->calculateScheduledTransactionTimeline($scheduled_transaction);
                        $dot_color = match ($payment_status) {
                            ScheduledTransactionPaymentStatuses::PAID => 'bg-green-500 border-white dark:border-neutral-800',
                            ScheduledTransactionPaymentStatuses::OVERDUE => 'bg-red-500 border-white dark:border-neutral-800',
                            ScheduledTransactionPaymentStatuses::PENDING => 'border-dashed border-neutral-400 bg-white dark:bg-neutral-800',
                        };
                        @endphp
                        <div class="relative h-2 rounded-full bg-neutral-100 dark:bg-neutral-700">
                            <div class="absolute inset-y-0 start-0 rounded-full bg-neutral-300 dark:bg-neutral-600" style="width: {{ $this->elapsedMonthPct }}%"></div>
                            @if ($this->isCurrentMonth && $this->elapsedMonthPct > 0 && $this->elapsedMonthPct < 100)
                            <div class="absolute -top-0.75 h-3.5 w-px bg-neutral-400 dark:bg-neutral-500" style="inset-inline-start: {{ $this->elapsedMonthPct }}%"></div>
                            @endif
                            <div class="absolute -top-0.5 size-3 rounded-full border-2 {{ $dot_color }}" style="inset-inline-start: calc({{ $timeline['dot_pct'] }}% - 6px)" title="{{ $timeline['title'] }}"></div>
                        </div>
                        <flux:badge color="{{ match ($payment_status) { ScheduledTransactionPaymentStatuses::PAID => 'green', ScheduledTransactionPaymentStatuses::OVERDUE => 'red', default => 'zinc' } }}" size="sm">
                            {{ __("scheduled_transaction_payment_statuses.{$payment_status->value}") }}
                        </flux:badge>
                        <div>
                            <flux:dropdown>
                                <flux:button size="sm" icon="ellipsis-vertical" icon:variant="micro" square />
                                <flux:menu>
                                    <flux:menu.item icon="pencil" :href="route('schedulers.edit', [$scheduled_transaction->signature, $this->current_time->format('Y-m-d')])" wire:navigate>
                                        {{ __('Edit') }}
                                    </flux:menu.item>
                                    <flux:menu.group heading="{{ __('Scheduler') }}">
                                        <flux:modal.trigger :name="'select-transaction-to-sync-' . $scheduled_transaction->id">
                                            <flux:menu.item icon="tag">{{ __('Sync with scheduler') }}</flux:menu.item>
                                        </flux:modal.trigger>
                                        <flux:modal.trigger :name="'select-transactions-to-vinculate-' . $scheduled_transaction->id">
                                            <flux:menu.item icon="calculator">{{ __('Adjust scheduler value') }}</flux:menu.item>
                                        </flux:modal.trigger>
                                    </flux:menu.group>
                                </flux:menu>
                            </flux:dropdown>
                            <flux:modal :name="'select-transaction-to-sync-' . $scheduled_transaction->id" class="md:w-96">
                                <livewire:transactions.sync :$scheduled_transaction :date="$this->current_time->format('Y-m-d')" :wire:key="'select-transaction-to-sync-' . $scheduled_transaction->id" @sync-completed="$refresh" />
                            </flux:modal>
                            <flux:modal :name="'select-transactions-to-vinculate-' . $scheduled_transaction->id" class="md:w-96">
                                <livewire:transactions.vinculate-scheduler-value-list :$scheduled_transaction :date="$this->current_time->format('Y-m-d')" :wire:key="'select-transactions-to-vinculate-' . $scheduled_transaction->id" @scheduled-transaction-value-adjusted="$refresh" />
                            </flux:modal>
                        </div>
                    </div>
                @endforeach

                <div class="flex flex-wrap items-center gap-4 pt-3">
                    <div class="flex items-center gap-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                        <span class="size-2.5 rounded-full bg-green-500"></span>
                        {{ __('Paid or received') }}
                    </div>
                    <div class="flex items-center gap-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                        <span class="size-2.5 rounded-full bg-red-500"></span>
                        {{ __('Overdue') }}
                    </div>
                    <div class="flex items-center gap-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                        <span class="size-2.5 rounded-full border border-dashed border-neutral-400"></span>
                        {{ __('Pending') }}
                    </div>
                    @if ($this->isCurrentMonth)
                    <div class="flex items-center gap-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                        <span class="h-3 w-px bg-neutral-400 dark:bg-neutral-500"></span>
                        {{ __('Today, :date', ['date' => now()->isoFormat('MMM D')]) }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <div class="col-span-12 flex items-center gap-1">
        <flux:text size="lg" variant="strong">
            {{ __('Plannings') }}
        </flux:text>
        <x-about.help topic="plannings" />
        <flux:badge color="{{ $this->planned_transactions_included_in_total ? 'green' : 'zinc' }}" size="sm">
            {{ $this->planned_transactions_included_in_total ? __('Included in totals') : __('Not included in totals') }}
        </flux:badge>
        <div class="flex-1"></div>
        <flux:button size="sm" icon:trailing="plus" :href="route('plannings.add')" wire:navigate>
            {{ __('Add Planning') }}
        </flux:button>
    </div>

    <flux:skeleton.group class="col-span-12 grid md:grid-cols-3 gap-2" animate="shimmer" wire:loading wire:target="decrementMonth, incrementMonth, refreshCurrentTime">
        @foreach(range(1, 3) as $index)
        <div class="flex min-h-32 rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800" wire:key="planning-skeleton-{{ $index }}">
            <div class="flex flex-col justify-start w-full">
                <flux:skeleton class="h-6 w-3/4 mb-2" />
                <flux:skeleton class="h-4 w-1/2" />
                <div class="flex-1"></div>
                <flux:skeleton class="h-2 w-full mt-4" />
            </div>
        </div>
        @endforeach
    </flux:skeleton.group>

    <section class="col-span-12 grid md:grid-cols-3 gap-2" wire:loading.remove wire:target="decrementMonth, incrementMonth, refreshCurrentTime">
        @foreach($this->plannedTransactions as $planned_transaction)
        @php $progress = $this->calculatePlanningProgress($planned_transaction); @endphp
        <div class="flex flex-col gap-1 rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800" wire:key="planning-{{ $planned_transaction->id }}" x-data="{ expanded: false }">
            <div class="flex items-center gap-2">
                <button class="flex min-w-0 items-center gap-2 cursor-pointer rounded-full hover:bg-gray-200 dark:hover:bg-neutral-600" @click="expanded = !expanded">
                    <flux:icon.chevron-up x-show="expanded" variant="mini" />
                    <flux:icon.chevron-down x-show="!expanded" variant="mini" />
                    <flux:heading variant="strong" class="truncate" title="{{ $planned_transaction->description }}">{{ $planned_transaction->description }}</flux:heading>
                </button>
                <div class="flex-1"></div>
                <flux:badge color="{{ $progress['badge_color'] }}" size="sm">{{ $progress['badge'] }}</flux:badge>
                <flux:dropdown>
                    <flux:button size="sm" icon="ellipsis-vertical" icon:variant="micro" square />
                    <flux:menu>
                        <flux:menu.item icon="pencil" :href="route('plannings.edit', [$planned_transaction->signature, $this->current_time->format('Y-m-d')])" wire:navigate>
                            {{ __('Edit') }}
                        </flux:menu.item>
                        <flux:menu.group heading="{{ __('Planning') }}">
                            <flux:modal.trigger :name="'select-transactions-to-sync-planning-' . $planned_transaction->id">
                                <flux:menu.item icon="tag">{{ __('Sync with planning') }}</flux:menu.item>
                            </flux:modal.trigger>
                            <flux:modal.trigger :name="'select-transactions-to-vinculate-planning-' . $planned_transaction->id">
                                <flux:menu.item icon="calculator">{{ __('Adjust planning value') }}</flux:menu.item>
                            </flux:modal.trigger>
                        </flux:menu.group>
                    </flux:menu>
                </flux:dropdown>
                <flux:modal :name="'select-transactions-to-sync-planning-' . $planned_transaction->id" class="md:w-96">
                    <livewire:transactions.sync-transactions-to-planning :$planned_transaction :date="$this->current_time->format('Y-m-d')" :wire:key="'select-transactions-to-sync-planning-' . $planned_transaction->id" @sync-completed="$refresh" />
                </flux:modal>
                <flux:modal :name="'select-transactions-to-vinculate-planning-' . $planned_transaction->id" class="md:w-96">
                    <livewire:transactions.vinculate-planning-value-list :$planned_transaction :date="$this->current_time->format('Y-m-d')" :wire:key="'select-transactions-to-vinculate-planning-' . $planned_transaction->id" @planning-value-adjusted="$refresh" />
                </flux:modal>
            </div>
            <flux:text size="sm" variant="subtle">
                {{ __('R$ :actual spent of R$ :planned planned', ['actual' => money($progress['actual']), 'planned' => money($progress['planned'])]) }}
            </flux:text>
            <div x-show="expanded" x-collapse>
                @php $planned_transaction_final_value = $this->calculatePlannedTransactionFinalValue($planned_transaction); @endphp
                <flux:text>{{ __('Description: :description', ['description' => $planned_transaction->description]) }}</flux:text>
                <flux:text>{{ __('Original expected value: R$ :amount', ['amount' => money($planned_transaction->expected_amount)]) }}</flux:text>
                <flux:text>{{ __('Final expected value: R$ :amount', ['amount' => money($planned_transaction_final_value)]) }}</flux:text>
                <flux:text>{{ __('Current balance: R$ :amount', ['amount' => money($this->calculatePlannedTransactionBalance($planned_transaction))]) }}</flux:text>
                <flux:text>{{ __('Short signature: :signature', ['signature' => $planned_transaction->shortSignature()]) }}</flux:text>
            </div>
            <div class="flex-1"></div>
            <div class="flex items-center gap-3">
                <flux:progress class="flex-1" :color="$progress['badge_color']" :value="$progress['pct']" max="100" />
                <span class="w-11 text-end text-sm tabular-nums {{ $progress['over'] ? 'text-red-600 dark:text-red-400' : 'text-neutral-600 dark:text-neutral-300' }}">{{ number_format($progress['pct'], 0) }}%</span>
            </div>
        </div>
        @endforeach
    </section>

    <div class="col-span-12 md:col-span-6 mt-2 flex items-center gap-1">
        <flux:text size="lg" variant="strong">{{ __('Biggest outcomes') }}</flux:text>
        <flux:text size="sm" variant="subtle">{{ $this->current_time->copy()->startOfMonth()->isoFormat('MMM D') }}–{{ min(now()->day, $this->current_time->daysInMonth) }}</flux:text>
    </div>
    <div class="col-span-12 md:col-span-6 mt-2 flex items-center gap-1">
        <flux:text size="lg" variant="strong">{{ __('Biggest incomes') }}</flux:text>
        <flux:text size="sm" variant="subtle">{{ $this->current_time->copy()->startOfMonth()->isoFormat('MMM D') }}–{{ min(now()->day, $this->current_time->daysInMonth) }}</flux:text>
    </div>
    <section class="col-span-12 md:col-span-6">
        <div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white p-2 dark:border-neutral-700 dark:bg-neutral-800">
            <div style="min-width: 420px;">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>{{ __('Description') }}</flux:table.column>
                        <flux:table.column>{{ __('Date') }}</flux:table.column>
                        <flux:table.column>{{ __('Account') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('Amount') }}</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($this->topOutcomes as $key => $row)
                            <flux:table.row wire:key="top-outcome-{{ $key }}">
                                <flux:table.cell variant="strong">{{ $row['description'] }}</flux:table.cell>
                                <flux:table.cell>{{ $row['date'] }}</flux:table.cell>
                                <flux:table.cell>{{ $row['account'] }}</flux:table.cell>
                                <flux:table.cell class="text-red-600 dark:text-red-400" align="end">R${{ money($row['amount']) }}</flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </div>
        </div>
    </section>
    <section class="col-span-12 md:col-span-6">
        <div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white p-2 dark:border-neutral-700 dark:bg-neutral-800">
            <div style="min-width: 420px;">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>{{ __('Description') }}</flux:table.column>
                        <flux:table.column>{{ __('Date') }}</flux:table.column>
                        <flux:table.column>{{ __('Account') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('Amount') }}</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($this->topIncomes as $key => $row)
                            <flux:table.row wire:key="top-income-{{ $key }}">
                                <flux:table.cell variant="strong">{{ $row['description'] }}</flux:table.cell>
                                <flux:table.cell>{{ $row['date'] }}</flux:table.cell>
                                <flux:table.cell>{{ $row['account'] }}</flux:table.cell>
                                <flux:table.cell class="text-green-600 dark:text-green-400" align="end">R${{ money($row['amount']) }}</flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </div>
        </div>
    </section>
</main>
