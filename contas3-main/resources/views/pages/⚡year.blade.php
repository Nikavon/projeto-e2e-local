<?php

use App\Concerns\Live\WithCurrentFamily;
use App\Concerns\Live\WithCurrentTime;
use App\Concerns\Live\WithPlannedTransactionsIncludedInTotal;
use App\Concerns\Live\WithProjectedMonthsIncludedInTotal;
use App\Concerns\Live\WithScheduledTransactionsIncludedInTotal;
use App\Contracts\GetsPlannedTransactionYearSummaries;
use App\Contracts\GetsScheduledTransactionYearSummaries;
use App\Contracts\GetsTransactions;
use App\Contracts\GetsYearAmounts;
use App\Models\Transaction;
use Carbon\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Year')] class extends Component
{
    use WithCurrentFamily, WithCurrentTime, WithPlannedTransactionsIncludedInTotal, WithProjectedMonthsIncludedInTotal, WithScheduledTransactionsIncludedInTotal;

    public function boot()
    {
        $this->refreshCurrentTime();
        $this->refreshCurrentFamily();
    }

    #[Computed]
    public function yearFigures(): array
    {
        if (! $this->current_family) {
            return $this->emptyYearFigures();
        }

        return app(GetsYearAmounts::class)->getYearFiguresByFamily(
            $this->current_family,
            $this->current_time->year,
            (bool) $this->scheduled_transactions_included_in_total,
            (bool) $this->planned_transactions_included_in_total,
        );
    }

    #[Computed]
    public function previousYearFigures(): array
    {
        if (! $this->current_family) {
            return $this->emptyYearFigures();
        }

        return app(GetsYearAmounts::class)->getYearFiguresByFamily(
            $this->current_family,
            $this->current_time->year - 1,
            (bool) $this->scheduled_transactions_included_in_total,
            (bool) $this->planned_transactions_included_in_total,
        );
    }

    /**
     * The last month of the year that is already in the past (or the current month itself,
     * which counts as actual even though incomplete). 12 for a past year, 0 for a future one.
     */
    private function lastActualMonth(): int
    {
        $this_year = now()->year;
        $year = $this->current_time->year;

        if ($year < $this_year) {
            return 12;
        }

        if ($year > $this_year) {
            return 0;
        }

        return now()->month;
    }

    #[Computed]
    public function isEntirelyProjectedYear(): bool
    {
        return $this->current_time->year > now()->year;
    }

    #[Computed]
    public function projectionToggleDisabled(): bool
    {
        // A past year has nothing left to project, so the toggle can't change anything.
        return $this->current_time->year < now()->year;
    }

    public function isProjectedMonth(int $month): bool
    {
        return $month > $this->lastActualMonth();
    }

    /**
     * The last month index that totals, percentages and the balance chart's closing value
     * should cover. A future year has no actual months at all, so turning projection off would
     * blank the whole page - it's clamped to the full year instead.
     */
    #[Computed]
    public function untilMonth(): int
    {
        if ($this->isEntirelyProjectedYear || $this->projected_months_included_in_total) {
            return 12;
        }

        return $this->lastActualMonth();
    }

    private function sumOverMonths(array $year_figures, string $key): float
    {
        $sum = 0.0;
        foreach (range(1, $this->untilMonth) as $month) {
            $sum += $year_figures['months'][$month][$key];
        }

        return $sum;
    }

    #[Computed]
    public function income(): float
    {
        return $this->sumOverMonths($this->yearFigures, 'income');
    }

    #[Computed]
    public function outcome(): float
    {
        return $this->sumOverMonths($this->yearFigures, 'outcome');
    }

    #[Computed]
    public function net(): float
    {
        return $this->sumOverMonths($this->yearFigures, 'net');
    }

    #[Computed]
    public function previousIncome(): float
    {
        return $this->sumOverMonths($this->previousYearFigures, 'income');
    }

    #[Computed]
    public function previousOutcome(): float
    {
        return $this->sumOverMonths($this->previousYearFigures, 'outcome');
    }

    #[Computed]
    public function previousNet(): float
    {
        return $this->sumOverMonths($this->previousYearFigures, 'net');
    }

    /**
     * The relative change from $previous to $current, as a percentage, unless $unit is 'pt' -
     * used for the savings rate, where the meaningful comparison is the raw point difference
     * (e.g. 34% -> 37% is "+3 pts", not "+8.8%").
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

    #[Computed]
    public function savedRate(): float
    {
        return $this->income != 0.0 ? ($this->net / $this->income) * 100 : 0.0;
    }

    #[Computed]
    public function previousSavedRate(): float
    {
        return $this->previousIncome != 0.0 ? ($this->previousNet / $this->previousIncome) * 100 : 0.0;
    }

    /**
     * @return array<int, array{label: string, value: string, positive: ?bool, delta: array}>
     */
    #[Computed]
    public function summaryCards(): array
    {
        return [
            [
                'label' => __('Net for the year'),
                'value' => 'R$ '.money($this->net),
                'positive' => $this->net >= 0,
                'delta' => $this->delta($this->net, $this->previousNet, true),
            ],
            [
                'label' => __('Income'),
                'value' => 'R$ '.money($this->income),
                'positive' => null,
                'delta' => $this->delta($this->income, $this->previousIncome, true),
            ],
            [
                'label' => __('Outcome'),
                'value' => 'R$ '.money(abs($this->outcome)),
                'positive' => null,
                'delta' => $this->delta($this->outcome, $this->previousOutcome, false),
            ],
            [
                'label' => __('Saved of what came in'),
                'value' => number_format($this->savedRate, 1).'%',
                'positive' => null,
                'delta' => $this->delta($this->savedRate, $this->previousSavedRate, true, 'pt'),
            ],
        ];
    }

    private function monthLabel(int $month): string
    {
        return Carbon::create($this->current_time->year, $month)->isoFormat('MMM');
    }

    /**
     * @return array<int, array{month: int, label: string, income: float, outcome: float, income_pct: float, outcome_pct: float, projected: bool}>
     */
    #[Computed]
    public function monthBars(): array
    {
        $months = $this->yearFigures['months'];

        $max = 1.0;
        foreach ($months as $figures) {
            $max = max($max, abs($figures['income']), abs($figures['outcome']));
        }

        return collect(range(1, 12))->map(fn (int $month) => [
            'month' => $month,
            'label' => $this->monthLabel($month),
            'income' => $months[$month]['income'],
            'outcome' => $months[$month]['outcome'],
            'income_pct' => min(100, (abs($months[$month]['income']) / $max) * 100),
            'outcome_pct' => min(100, (abs($months[$month]['outcome']) / $max) * 100),
            'projected' => $this->isProjectedMonth($month),
        ])->all();
    }

    /**
     * @return array<int, array{label: string, net: float, income: float, outcome: float}>
     */
    #[Computed]
    public function quarters(): array
    {
        $months = $this->yearFigures['months'];

        return collect(range(0, 3))->map(function (int $quarter) use ($months) {
            $start = $quarter * 3 + 1;
            $end = $start + 2;
            $income = 0.0;
            $outcome = 0.0;
            foreach (range($start, $end) as $month) {
                $income += $months[$month]['income'];
                $outcome += $months[$month]['outcome'];
            }

            return [
                'label' => 'Q'.($quarter + 1).' · '.$this->monthLabel($start).'–'.$this->monthLabel($end),
                'net' => $income + $outcome,
                'income' => $income,
                'outcome' => $outcome,
            ];
        })->all();
    }

    /**
     * @return array<int, array{month: string, amount: float}>
     */
    #[Computed]
    public function balanceChartData(): array
    {
        $cumulative = $this->yearFigures['cumulative'];

        return collect(range(1, 12))->map(fn (int $month) => [
            'month' => $this->monthLabel($month),
            'amount' => $cumulative[$month],
        ])->all();
    }

    #[Computed]
    public function balanceRange(): string
    {
        $close = $this->yearFigures['cumulative'][$this->untilMonth] ?? 0.0;
        $close_date = $this->untilMonth > 0
            ? Carbon::create($this->current_time->year, $this->untilMonth)->endOfMonth()->isoFormat('MMM D')
            : 'Jan 1';

        // Monthly balances never carry over in this app, so a year always opens at zero - there
        // is no inherited balance from the previous year.
        return __('R$ 0,00 on Jan 1 → R$ :amount on :date', ['amount' => money($close), 'date' => $close_date]);
    }

    #[Computed]
    public function coverageLabel(): string
    {
        if ($this->isEntirelyProjectedYear) {
            return __('Every month projected from schedulers and plannings');
        }

        $last_actual = $this->lastActualMonth();

        if ($last_actual >= 12) {
            return __('Jan–Dec, all actual');
        }

        if ($this->projected_months_included_in_total) {
            return __(':from–:to actual, :from_projected–Dec projected from schedulers and plannings', [
                'from' => $this->monthLabel(1),
                'to' => $this->monthLabel($last_actual),
                'from_projected' => $this->monthLabel($last_actual + 1),
            ]);
        }

        return __(':from–:to actual only', ['from' => $this->monthLabel(1), 'to' => $this->monthLabel($last_actual)]);
    }

    /**
     * The shape returned by GetsYearAmounts, zero-filled - used while no family is selected yet.
     */
    private function emptyYearFigures(): array
    {
        $zero_origin = ['scheduled' => 0.0, 'planned' => 0.0, 'unknown' => 0.0];
        $months = collect(range(1, 12))->mapWithKeys(fn (int $month) => [$month => ['income' => 0.0, 'outcome' => 0.0, 'net' => 0.0]]);
        $cumulative = collect(range(1, 12))->mapWithKeys(fn (int $month) => [$month => 0.0]);
        $origin_by_month = collect(range(1, 12))->mapWithKeys(fn (int $month) => [$month => $zero_origin]);

        return [
            'months' => $months->all(),
            'cumulative' => $cumulative->all(),
            'income_by_origin' => $origin_by_month->all(),
            'outcome_by_origin' => $origin_by_month->all(),
        ];
    }

    /**
     * Every account's outcome for the year, by month, and its share of the recorded total.
     * Deliberately ignores the include-schedulers/include-plannings toggles: a scheduler or
     * planning belongs to the family, not to an account, so there is no correct account to
     * attribute it to. Only the "include projected months" toggle applies here, by truncating
     * which months count towards the totals and shares.
     *
     * @return array{rows: array, all_accounts_cells: array<int, array{value: float, counted: bool}>, recorded_outcome: float}
     */
    #[Computed]
    public function accountMatrix(): array
    {
        if (! $this->current_family) {
            return ['rows' => [], 'all_accounts_cells' => [], 'recorded_outcome' => 0.0];
        }

        $matrix = app(GetsYearAmounts::class)->getExitsAmountByAccountByMonthOfYearByFamily($this->current_family, $this->current_time->year);
        $accounts = $this->current_family->accounts;

        $max_cell = 1.0;
        foreach ($matrix as $months) {
            foreach (range(1, $this->untilMonth) as $month) {
                $max_cell = max($max_cell, abs($months[$month] ?? 0.0));
            }
        }

        $rows = [];
        $all_months_total = array_fill_keys(range(1, 12), 0.0);
        $recorded_outcome = 0.0;

        foreach ($accounts as $account) {
            $account_months = $matrix[$account->id] ?? array_fill_keys(range(1, 12), 0.0);
            $account_total = 0.0;
            $cells = [];

            foreach (range(1, 12) as $month) {
                $value = $account_months[$month] ?? 0.0;
                $counted = $month <= $this->untilMonth;

                if ($counted) {
                    $account_total += $value;
                    $all_months_total[$month] += $value;
                }

                $cells[$month] = [
                    'value' => $value,
                    'counted' => $counted,
                    'intensity' => min(1, abs($value) / $max_cell),
                ];
            }

            $rows[] = [
                'id' => $account->id,
                'name' => $account->name,
                'meta' => __("account_types.{$account->type->value}"),
                'cells' => $cells,
                'total' => $account_total,
            ];

            $recorded_outcome += $account_total;
        }

        foreach ($rows as &$row) {
            $row['share_pct'] = $recorded_outcome != 0.0 ? (abs($row['total']) / abs($recorded_outcome)) * 100 : 0.0;
        }
        unset($row);

        $all_accounts_cells = collect(range(1, 12))->mapWithKeys(fn (int $month) => [$month => [
            'value' => $all_months_total[$month],
            'counted' => $month <= $this->untilMonth,
        ]])->all();

        return [
            'rows' => $rows,
            'rows_by_share' => collect($rows)->sortByDesc(fn ($row) => abs($row['total']))->values()->all(),
            'all_accounts_cells' => $all_accounts_cells,
            'recorded_outcome' => $recorded_outcome,
        ];
    }

    /**
     * The headline Outcome card and the account matrix's recorded outcome can legitimately
     * disagree: the headline may add a scheduler's projected amount, or drop a transaction
     * that's linked to an included scheduler/planning, while the matrix always counts every
     * recorded transaction in full. Only worth showing when they actually differ.
     */
    #[Computed]
    public function outcomeReconciliationNeeded(): bool
    {
        return abs($this->accountMatrix['recorded_outcome'] - $this->outcome) > 0.005;
    }

    /**
     * @return array<int, array{signature: string, description: string, type_label: string, expected_amount: float, final_value: float, dots: array, summary_text: string}>
     */
    #[Computed]
    public function schedulerSummaries(): array
    {
        if (! $this->current_family) {
            return [];
        }

        $summaries = app(GetsScheduledTransactionYearSummaries::class)->getScheduledTransactionYearSummariesByFamily($this->current_family, $this->current_time->year, now());

        return $summaries->map(function (array $summary) {
            $dots = collect(range(1, 12))->map(function (int $month) use ($summary) {
                $entry = $summary['months'][$month];

                if ($entry === null) {
                    return ['state' => 'not_scheduled', 'title' => $this->monthLabel($month).': '.__('Not scheduled')];
                }

                return [
                    'state' => $entry['status']->value,
                    'title' => $this->monthLabel($month).': '.__("scheduled_transaction_payment_statuses.{$entry['status']->value}"),
                ];
            })->all();

            $summary_text = collect($summary['status_counts'])
                ->map(fn (int $count, string $status) => $count.' '.mb_strtolower(__("scheduled_transaction_payment_statuses.{$status}")))
                ->implode(' · ');

            return [
                'signature' => $summary['signature'],
                'description' => $summary['description'],
                'type_label' => __("scheduled_transaction_type.{$summary['type']->value}"),
                'expected_amount' => $summary['expected_amount'],
                'final_value' => $summary['final_value'],
                'dots' => $dots,
                'summary_text' => $summary_text,
            ];
        })->values()->all();
    }

    /**
     * @return array<int, array{signature: string, name: string, subtitle: string, badge: string, badge_color: string, pct: float}>
     */
    #[Computed]
    public function planningSummaries(): array
    {
        if (! $this->current_family) {
            return [];
        }

        $summaries = app(GetsPlannedTransactionYearSummaries::class)->getPlannedTransactionYearSummariesByFamily($this->current_family, $this->current_time->year);

        return $summaries->map(function (array $summary) {
            $planned = $summary['total_planned'];
            $actual = $summary['total_actual'];
            $over = abs($actual) > abs($planned);
            $pct = $planned != 0.0 ? (abs($actual) / abs($planned)) * 100 : 0.0;

            return [
                'signature' => $summary['signature'],
                'name' => $summary['description'],
                'subtitle' => __('R$ :actual spent of R$ :planned planned', ['actual' => money(abs($actual)), 'planned' => money(abs($planned))]),
                'badge' => $over
                    ? __('Over by R$ :amount', ['amount' => money(abs($actual) - abs($planned))])
                    : __('R$ :amount left', ['amount' => money(abs($planned) - abs($actual))]),
                'badge_color' => $over ? 'red' : 'green',
                'pct' => min(100, $pct),
                'over' => $over,
            ];
        })->values()->all();
    }

    private function compactMoney(float $amount): string
    {
        $abs = abs($amount);

        return $abs >= 1000
            ? number_format($abs / 1000, 1, ',', '.').'k'
            : number_format($abs, 0, ',', '.');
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
            ->getBiggestExitsTransactionsByYearByFamily($this->current_family, $this->current_time->year, limit: 5, until_month: $this->untilMonth)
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
            ->getBiggestEntriesTransactionsByYearByFamily($this->current_family, $this->current_time->year, limit: 5, until_month: $this->untilMonth)
            ->map(fn (Transaction $transaction) => $this->transactionRow($transaction))
            ->all();
    }
};
?>

<main class="grid grid-cols-12 gap-4">
    <section class="col-span-12 relative h-32 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
        <div>
            <img src="{{ Vite::asset('resources/images/h-co-pjJdOE2XBRU-unsplash.jpg') }}" alt="Witness of Time" class="absolute inset-0 size-full object-cover" />
            <!-- Photo by <a href="https://unsplash.com/@hngstrm?utm_source=unsplash&utm_medium=referral&utm_content=creditCopyText">H&CO</a> on <a href="https://unsplash.com/photos/a-row-of-wooden-drawers-with-numbers-on-them-pjJdOE2XBRU?utm_source=unsplash&utm_medium=referral&utm_content=creditCopyText">Unsplash</a> -->
        </div>
        <div class="absolute inset-0 bg-linear-to-t from-white/80 to-transparent dark:from-neutral-900/80"></div>
        <div class="absolute inset-x-0 bottom-0 flex items-end gap-2 p-4">
            <flux:text size="xl">{{ __('Your year in :year', ['year' => $this->current_time->year]) }}</flux:text>
            <flux:text size="sm" variant="subtle">{{ $this->coverageLabel }}</flux:text>
        </div>
    </section>

    <div class="col-span-12 md:flex flex-col md:flex-row items-center gap-2 min-h-8">
        <div class="flex items-center gap-1 mb-4 md:mb-0">
            <flux:text size="lg" variant="strong">
                {{ __('Your year at a glance') }}
            </flux:text>
            <x-about.help topic="year" />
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
                <flux:field variant="inline">
                    <flux:label>{{ __('Include projected months') }}</flux:label>
                    <flux:switch wire:model.live="projected_months_included_in_total" :disabled="$this->projectionToggleDisabled" />
                </flux:field>
                <flux:separator variant="subtle" />
                <flux:button class="justify-start -m-2 px-2!" variant="subtle" size="sm" wire:click="refreshCurrentTime(true)" wire:loading.attr="disabled">
                    {{ __('Go to current year') }}
                </flux:button>
            </flux:popover>
        </flux:dropdown>
        <div class="h-8 flex-1 md:flex-none">
            <flux:badge class="w-full flex items-center justify-center gap-2 h-full">
                <button wire:loading.attr="disabled" class="cursor-pointer rounded-full hover:bg-gray-200 dark:hover:bg-neutral-600" wire:click="decrementYear">
                    <flux:icon.chevron-left variant="mini" />
                </button>
                <span wire:loading.remove wire:target="decrementYear, incrementYear, refreshCurrentTime">{{ $this->current_time->year }}</span>
                <flux:icon icon="loading" variant="mini" wire:loading wire:target="decrementYear, incrementYear, refreshCurrentTime" />
                <button wire:loading.attr="disabled" class="cursor-pointer rounded-full hover:bg-gray-200 dark:hover:bg-neutral-600" wire:click="incrementYear">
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
                    <span>{{ $card['delta']['sign'] }}{{ number_format($card['delta']['value'], 1) }}{{ $card['delta']['unit'] }} {{ __('vs :year', ['year' => $this->current_time->year - 1]) }}</span>
                </div>
            </div>
        </section>
    @endforeach

    <section class="col-span-12">
        <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
            <div class="mb-5 flex items-center gap-4">
                <flux:text size="lg" variant="strong">{{ __('Income and outcome by month') }}</flux:text>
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
                @foreach ($this->monthBars as $bar)
                    <div class="flex min-w-0 flex-1 flex-col items-center gap-2" wire:key="month-bar-{{ $bar['month'] }}">
                        <div class="flex h-44 w-full items-end justify-center gap-1">
                            <div
                                class="w-2/5 max-w-5 rounded-t-sm {{ $bar['projected'] ? 'border border-dashed border-green-500 bg-transparent' : 'bg-green-500' }}"
                                style="height: {{ $bar['income_pct'] }}%"
                                title="{{ $bar['label'] }} {{ __('income') }}: R$ {{ money($bar['income']) }}"
                            ></div>
                            <div
                                class="w-2/5 max-w-5 rounded-t-sm {{ $bar['projected'] ? 'border border-dashed border-red-500 bg-transparent' : 'bg-red-500' }}"
                                style="height: {{ $bar['outcome_pct'] }}%"
                                title="{{ $bar['label'] }} {{ __('outcome') }}: R$ {{ money($bar['outcome']) }}"
                            ></div>
                        </div>
                        <span class="text-xs {{ $bar['projected'] ? 'text-neutral-400 dark:text-neutral-500' : 'text-neutral-600 dark:text-neutral-300' }}">{{ $bar['label'] }}</span>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 grid grid-cols-2 gap-4 border-t border-neutral-100 pt-4 md:grid-cols-4 dark:border-neutral-700">
                @foreach ($this->quarters as $quarter)
                    <div class="grid gap-0.5">
                        <span class="text-xs tracking-wide text-neutral-500 dark:text-neutral-400">{{ $quarter['label'] }}</span>
                        <span class="text-lg font-semibold tabular-nums {{ $quarter['net'] >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                            R$ {{ money($quarter['net']) }}
                        </span>
                        <span class="text-xs text-neutral-600 tabular-nums dark:text-neutral-300">
                            R$ {{ money($quarter['income']) }} {{ __('in') }} · R$ {{ money(abs($quarter['outcome'])) }} {{ __('out') }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="col-span-12">
        <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
            <div class="mb-2 flex items-baseline gap-2">
                <flux:text size="lg" variant="strong">{{ __('Balance across the year') }}</flux:text>
                <div class="flex-1"></div>
                <span class="text-sm text-neutral-600 tabular-nums dark:text-neutral-300">{{ $this->balanceRange }}</span>
            </div>
            <flux:chart class="aspect-16/4 w-full" :value="$this->balanceChartData">
                <flux:chart.viewport class="size-full">
                    <flux:chart.svg>
                        <defs>
                            <linearGradient class="text-pink-500 dark:text-pink-400" id="area-gradient-year-balance" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="currentColor" stop-opacity="0.5" />
                                <stop offset="100%" stop-color="currentColor" stop-opacity="0" />
                            </linearGradient>
                        </defs>
                        <flux:chart.area field="amount" fill="url(#area-gradient-year-balance)" />
                        <flux:chart.line field="amount" class="text-pink-500 dark:text-pink-400" />
                        <flux:chart.axis axis="x" field="month">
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
                        <flux:chart.tooltip.heading field="month" />
                        <flux:chart.tooltip.value field="amount" :format="['maximumFractionDigits' => 2]" label="R$" />
                    </flux:chart.tooltip>
                </flux:chart.viewport>
            </flux:chart>
        </div>
    </section>

    <section class="col-span-12">
        <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
            <flux:text class="mb-4" size="lg" variant="strong">{{ __('Outcome by account') }}</flux:text>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($this->accountMatrix['rows_by_share'] ?? [] as $row)
                    <div class="grid gap-1.5" wire:key="account-share-{{ $row['id'] }}">
                        <div class="flex items-baseline gap-2">
                            <span class="text-sm font-medium text-neutral-800 dark:text-neutral-100">{{ $row['name'] }}</span>
                            <div class="flex-1"></div>
                            <span class="text-sm text-neutral-600 tabular-nums dark:text-neutral-300">R$ {{ money(abs($row['total'])) }}</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <flux:progress class="flex-1" color="red" :value="$row['share_pct']" max="100" />
                            <span class="w-11 text-end text-xs text-neutral-500 tabular-nums dark:text-neutral-400">{{ number_format($row['share_pct'], 1) }}%</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <div class="col-span-12 flex items-center gap-1">
        <flux:text size="lg" variant="strong">{{ __('Outcome by account and month') }}</flux:text>
        <x-about.help topic="year_by_account" />
    </div>
    <section class="col-span-12">
        <div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
            <div style="min-width: 880px; display: grid; grid-template-columns: 160px repeat(12, minmax(0, 1fr)) 96px; gap: 2px; align-items: center;">
                <span></span>
                @foreach (range(1, 12) as $month)
                    <span class="text-center text-xs {{ $month > $this->untilMonth ? 'text-neutral-400 dark:text-neutral-500' : 'text-neutral-600 dark:text-neutral-300' }}">{{ $this->monthLabel($month) }}</span>
                @endforeach
                <span class="pe-1 text-end text-xs text-neutral-500 dark:text-neutral-400">{{ __('Total') }}</span>

                @foreach ($this->accountMatrix['rows'] ?? [] as $row)
                    <div style="display: contents;" wire:key="account-row-{{ $row['id'] }}">
                        <div class="grid py-1.5">
                            <span class="text-sm font-medium text-neutral-800 dark:text-neutral-100">{{ $row['name'] }}</span>
                            <span class="text-xs text-neutral-500 dark:text-neutral-400">{{ $row['meta'] }}</span>
                        </div>
                        @foreach ($row['cells'] as $cell)
                            <span
                                class="rounded px-0.5 py-2 text-center text-xs tabular-nums"
                                style="background-color: rgb(248 113 113 / {{ number_format(0.05 + 0.4 * $cell['intensity'], 3) }}); opacity: {{ $cell['counted'] ? 1 : 0.5 }};"
                                title="{{ $row['name'] }} · R$ {{ money(abs($cell['value'])) }}"
                            >{{ $this->compactMoney($cell['value']) }}</span>
                        @endforeach
                        <span class="pe-1 text-end text-xs font-medium text-neutral-800 tabular-nums dark:text-neutral-100">R$ {{ money(abs($row['total'])) }}</span>
                    </div>
                @endforeach

                <div style="display: contents;">
                    <div class="grid border-t border-neutral-100 pt-2 dark:border-neutral-700">
                        <span class="text-sm font-semibold text-neutral-800 dark:text-neutral-100">{{ __('Recorded outcome') }}</span>
                        <span class="text-xs text-neutral-500 dark:text-neutral-400">{{ __('Monthly outcome') }}</span>
                    </div>
                    @foreach ($this->accountMatrix['all_accounts_cells'] ?? [] as $cell)
                        <span class="border-t border-neutral-100 py-2 text-center text-xs font-semibold text-neutral-800 tabular-nums dark:border-neutral-700 dark:text-neutral-100" style="opacity: {{ $cell['counted'] ? 1 : 0.5 }};">
                            {{ $this->compactMoney($cell['value']) }}
                        </span>
                    @endforeach
                    <span class="border-t border-neutral-100 pe-1 pt-2 text-end text-xs font-semibold text-neutral-800 tabular-nums dark:border-neutral-700 dark:text-neutral-100">
                        R$ {{ money(abs($this->accountMatrix['recorded_outcome'] ?? 0.0)) }}
                    </span>
                </div>
            </div>

            <flux:text class="mt-3" size="sm" variant="subtle">
                {{ __('Only recorded transactions. Schedulers and plannings belong to your family, not to an account, so they are not shown here.') }}
            </flux:text>
            @if ($this->outcomeReconciliationNeeded)
                <flux:text class="mt-1" size="sm" variant="subtle">
                    {{ __('Recorded R$ :recorded · counted in your totals R$ :counted', ['recorded' => money(abs($this->accountMatrix['recorded_outcome'] ?? 0.0)), 'counted' => money(abs($this->outcome))]) }}
                </flux:text>
            @endif
        </div>
    </section>

    <div class="col-span-12 flex items-center gap-2">
        <flux:text size="lg" variant="strong">{{ __('Schedulers') }}</flux:text>
        <flux:badge :color="$this->scheduled_transactions_included_in_total ? 'green' : 'zinc'" size="sm">
            {{ $this->scheduled_transactions_included_in_total ? __('Included in totals') : __('Not included in totals') }}
        </flux:badge>
    </div>
    <section class="col-span-12">
        <div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
            <div style="min-width: 800px;">
                <div class="grid items-center gap-3 border-b border-neutral-100 pb-2 dark:border-neutral-700" style="grid-template-columns: minmax(0, 220px) 112px minmax(0, 1fr) 152px;">
                    <span class="text-xs text-neutral-500 dark:text-neutral-400">{{ __('Description') }}</span>
                    <span class="text-end text-xs text-neutral-500 dark:text-neutral-400">{{ __('Expected') }}</span>
                    <span class="text-xs text-neutral-500 dark:text-neutral-400">{{ __('Status by month') }}</span>
                    <span class="text-xs text-neutral-500 dark:text-neutral-400">{{ __('Year') }}</span>
                </div>
                @foreach ($this->schedulerSummaries as $scheduler)
                    <div class="grid items-center gap-3 border-b border-neutral-100 py-2.5 dark:border-neutral-700" style="grid-template-columns: minmax(0, 220px) 112px minmax(0, 1fr) 152px;" wire:key="scheduler-{{ $scheduler['signature'] }}">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="truncate text-sm font-medium text-neutral-800 dark:text-neutral-100" title="{{ $scheduler['description'] }}">{{ $scheduler['description'] }}</span>
                            <flux:badge size="sm">{{ $scheduler['type_label'] }}</flux:badge>
                        </div>
                        <span class="text-end text-sm tabular-nums {{ $scheduler['final_value'] >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}" title="{{ __('Original expected value: R$ :amount', ['amount' => money($scheduler['expected_amount'])]) }}">
                            R$ {{ money($scheduler['final_value']) }}
                        </span>
                        <div class="grid gap-0.5" style="grid-template-columns: repeat(12, 1fr);">
                            @foreach ($scheduler['dots'] as $dot)
                                <span
                                    class="h-4.5 rounded {{ match ($dot['state']) {
                                        'paid' => 'bg-green-500',
                                        'overdue' => 'bg-red-500',
                                        'pending' => 'border border-dashed border-neutral-400 bg-transparent',
                                        default => 'bg-transparent',
                                    } }}"
                                    title="{{ $dot['title'] }}"
                                ></span>
                            @endforeach
                        </div>
                        <span class="text-xs text-neutral-600 dark:text-neutral-300">{{ $scheduler['summary_text'] }}</span>
                    </div>
                @endforeach

                <div class="flex items-center gap-4 pt-3">
                    <div class="flex items-center gap-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                        <span class="size-3.5 rounded bg-green-500"></span>
                        {{ __('Paid or received') }}
                    </div>
                    <div class="flex items-center gap-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                        <span class="size-3.5 rounded bg-red-500"></span>
                        {{ __('Overdue') }}
                    </div>
                    <div class="flex items-center gap-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                        <span class="size-3.5 rounded border border-dashed border-neutral-400"></span>
                        {{ __('Pending') }}
                    </div>
                    <div class="flex items-center gap-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                        <span class="size-3.5 rounded"></span>
                        {{ __('Not scheduled that month') }}
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="col-span-12 flex items-center gap-2">
        <flux:text size="lg" variant="strong">{{ __('Plannings') }}</flux:text>
        <flux:badge :color="$this->planned_transactions_included_in_total ? 'green' : 'zinc'" size="sm">
            {{ $this->planned_transactions_included_in_total ? __('Included in totals') : __('Not included in totals') }}
        </flux:badge>
    </div>
    <section class="col-span-12 grid gap-2 md:grid-cols-3">
        @foreach ($this->planningSummaries as $planning)
            <div class="flex flex-col gap-1 rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800" wire:key="planning-{{ $planning['signature'] }}">
                <div class="flex items-center gap-2">
                    <flux:heading>{{ $planning['name'] }}</flux:heading>
                    <div class="flex-1"></div>
                    <flux:badge :color="$planning['badge_color']" size="sm">{{ $planning['badge'] }}</flux:badge>
                </div>
                <flux:text size="sm" variant="subtle">{{ $planning['subtitle'] }}</flux:text>
                <div class="flex-1"></div>
                <div class="flex items-center gap-3">
                    <flux:progress class="flex-1" :color="$planning['badge_color']" :value="$planning['pct']" max="100" />
                    <span class="w-11 text-end text-sm tabular-nums {{ $planning['over'] ? 'text-red-600 dark:text-red-400' : 'text-neutral-600 dark:text-neutral-300' }}">{{ number_format($planning['pct'], 0) }}%</span>
                </div>
            </div>
        @endforeach
    </section>

    <div class="col-span-12 md:col-span-6 mt-2 flex items-center gap-1">
        <flux:text size="lg" variant="strong">{{ __('Biggest outcomes') }}</flux:text>
    </div>
    <div class="col-span-12 md:col-span-6 mt-2 flex items-center gap-1">
        <flux:text size="lg" variant="strong">{{ __('Biggest incomes') }}</flux:text>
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
