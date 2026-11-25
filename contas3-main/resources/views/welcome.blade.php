<?php

$balanceSeries = [2068, 2068, 2044, 1990, 1512, 1498, 1470, 1462, 1980, 1952, 1930, 1898, 1874, 1866, 2310, 2288, 2260, 2244, 2210, 2196, 2172, 2160, 2620, 2604, 2578, 2552, 2530, 2508, 2492, 2480];

$balanceChartData = collect($balanceSeries)
    ->values()
    ->map(fn ($amount, $index) => [
        'date' => sprintf('2026-09-%02d', $index + 1),
        'amount' => $amount,
    ])
    ->all();

$recentTransactions = [
    ['description' => 'Grocery shopping', 'date' => 'Sep 03', 'status' => __('Paid'), 'status_color' => 'green', 'tag' => __('Planning'), 'amount' => -318.42],
    ['description' => 'Salary', 'date' => 'Sep 01', 'status' => __('Received'), 'status_color' => 'green', 'tag' => __('Scheduler'), 'amount' => 4200.00],
    ['description' => 'Pix — Ana', 'date' => 'Aug 31', 'status' => __('Paid'), 'status_color' => 'green', 'tag' => null, 'amount' => -120.00],
    ['description' => 'Internet', 'date' => 'Aug 30', 'status' => __('Overdue'), 'status_color' => 'red', 'tag' => __('Scheduler'), 'amount' => -129.90],
];

$faqs = [
    [__('How do I get an account?'), __('Someone in the family creates it for you. There is no public sign-up, so nobody outside can register.')],
    [__('What is an invite code?'), __('A short code that adds you to a family. Enter the invite code you received to join a family; until you do, you see nothing.')],
    [__('Which banks are supported?'), __('Banco do Brasil, Caixa and Nubank, as bank accounts or credit cards.')],
    [__('Does it connect to my bank automatically?'), __('No. We enter transactions ourselves or import a statement. :app never touches the bank and cannot move money.', ['app' => config('app.name')])],
    [__('Where is my data stored?'), __('On the server the family runs. It is not shared with anyone, and there is no analytics or advertising in the app.')],
    [__('Can I be in more than one family?'), __('Yes. You switch the current family from your profile, and each one keeps its own accounts and transactions.')],
];

?>
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="antialiased bg-neutral-950 text-neutral-200">
        <div class="min-h-screen">

            <header class="max-w-6xl mx-auto flex items-center justify-between gap-4 px-6 py-5">
                <x-app-logo href="{{ url('/') }}" />
                <nav class="flex items-center gap-6">
                    <a href="#what" class="hidden text-sm text-neutral-400 hover:text-neutral-100 sm:inline">{{ __('What it is') }}</a>
                    <a href="#inside" class="hidden text-sm text-neutral-400 hover:text-neutral-100 sm:inline">{{ __('Inside the app') }}</a>
                    <a href="#faq" class="hidden text-sm text-neutral-400 hover:text-neutral-100 sm:inline">{{ __('Questions') }}</a>
                    @auth
                        <flux:button variant="primary" size="sm" :href="route('home')" wire:navigate>{{ __('Go to Dashboard') }}</flux:button>
                    @else
                        <flux:button variant="primary" size="sm" :href="route('login')" wire:navigate>{{ __('Sign In') }}</flux:button>
                    @endauth
                </nav>
            </header>

            <main class="max-w-6xl mx-auto flex flex-col gap-16 px-6 pb-16">

                {{-- Hero --}}
                <section class="grid gap-2 pt-6 lg:grid-cols-2 lg:items-stretch">
                    <div class="flex flex-col justify-center gap-5 rounded-xl border border-neutral-800 bg-neutral-900 p-8 sm:p-10">
                        <div class="flex items-center gap-2">
                            <flux:badge color="zinc" size="sm">{{ __('Invite only') }}</flux:badge>
                            <flux:badge color="green" size="sm">{{ __('Our own server') }}</flux:badge>
                        </div>
                        <h1 class="text-4xl font-semibold tracking-tight text-white text-balance">{{ __('Our money, in one place we both trust.') }}</h1>
                        <p class="max-w-md text-[17px] leading-relaxed text-neutral-300 text-balance">
                            {{ __('We built :app for our own family: every account, every card, every bill that comes back each month, on one screen we can both open. No spreadsheet to keep in sync, no arguing about what was already paid.', ['app' => config('app.name')]) }}
                        </p>
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            @auth
                                <flux:button variant="primary" icon:trailing="arrow-right-circle" :href="route('home')" wire:navigate>{{ __('Go to Dashboard') }}</flux:button>
                            @else
                                <flux:button variant="primary" icon:trailing="arrow-right-circle" :href="route('login')" wire:navigate>{{ __('Sign In') }}</flux:button>
                                <flux:button variant="outline" icon="user-group" :href="route('login')" wire:navigate>{{ __('Enter Invite Code') }}</flux:button>
                            @endauth
                        </div>
                        <p class="text-sm text-neutral-500">{{ __('There is no public sign-up. Someone in the family creates your account and sends you an invite code.') }}</p>
                    </div>
                    <div class="relative min-h-[320px] overflow-hidden rounded-xl border border-neutral-800 bg-neutral-900 lg:min-h-0">
                        <img src="{{ Vite::asset('resources/images/omid-armin-8Nppe0yLmn8-unsplash.jpg') }}" alt="Person holding fan of 100 US dollar bill" class="absolute inset-0 size-full object-cover" />
                        <!-- Photo by <a href="https://unsplash.com/@itsomidarmin?utm_source=unsplash&utm_medium=referral&utm_content=creditCopyText">omid armin</a> on <a href="https://unsplash.com/photos/person-holding-fan-of-100-us-dollar-bill-8Nppe0yLmn8?utm_source=unsplash&utm_medium=referral&utm_content=creditCopyText">Unsplash</a> -->
                        <div class="absolute inset-0 bg-gradient-to-t from-neutral-950/95 via-neutral-950/40 to-transparent"></div>
                        <div class="absolute inset-x-0 bottom-0 flex flex-col gap-3 p-6">
                            <span class="text-sm text-neutral-300">{{ __('Your balance · September 2026') }}</span>
                            <span class="text-2xl font-semibold tabular-nums text-white">R$ {{ money(2480) }}</span>
                            <div class="flex gap-8 border-t border-white/10 pt-3">
                                <div class="flex flex-col gap-0.5">
                                    <span class="text-xs text-neutral-400">{{ __('Income') }}</span>
                                    <span class="text-sm font-medium tabular-nums text-green-400">R$ {{ money(6120) }}</span>
                                </div>
                                <div class="flex flex-col gap-0.5">
                                    <span class="text-xs text-neutral-400">{{ __('Outcome') }}</span>
                                    <span class="text-sm font-medium tabular-nums text-red-400">R$ {{ money(3640) }}</span>
                                </div>
                                <div class="flex flex-col gap-0.5">
                                    <span class="text-xs text-neutral-400">{{ __('Pending') }}</span>
                                    <span class="text-sm font-medium tabular-nums text-white">R$ {{ money(318.42) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- What it is --}}
                <section id="what" class="grid gap-12 lg:grid-cols-2">
                    <div class="flex flex-col gap-4">
                        <span class="text-sm text-neutral-500">{{ __('What :app is', ['app' => config('app.name')]) }}</span>
                        <h2 class="text-3xl font-semibold tracking-tight text-white text-balance">{{ __('A private ledger for one household, and nothing more.') }}</h2>
                    </div>
                    <div class="flex flex-col gap-5">
                        <p class="text-base leading-relaxed text-neutral-300 text-balance">
                            {{ __('It is a small web app we run ourselves. We add what comes in and what goes out, tell it which bills repeat every month, and it keeps the running balance so nobody has to hold the numbers in their head. It is not a bank, it does not move money, and it will never try to sell us anything.') }}
                        </p>
                        <div class="flex flex-col gap-3">
                            @foreach ([
                                __('One family, one set of accounts — everyone sees the same numbers.'),
                                __('Bank accounts and credit cards side by side, in R$.'),
                                __('Recurring bills and budgets that come back on their own each month.'),
                                __('Our data on our server. Nothing leaves the family.'),
                            ] as $point)
                                <div class="flex items-start gap-3">
                                    <flux:icon.check variant="mini" class="mt-0.5 shrink-0 text-green-400" />
                                    <span class="text-base leading-snug text-neutral-300">{{ $point }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                {{-- Inside the app --}}
                <section id="inside" class="flex flex-col gap-6">
                    <div class="flex items-baseline justify-between gap-4">
                        <h2 class="text-3xl font-semibold tracking-tight text-white">{{ __('This is the whole app.') }}</h2>
                        <span class="text-sm text-neutral-500">{{ __('Home, September 2026') }}</span>
                    </div>
                    <div class="rounded-xl border border-neutral-800 bg-neutral-900 p-4 sm:p-6">
                        <div class="rounded-xl border border-neutral-700 bg-neutral-950 p-4 sm:p-6">
                            <div class="flex flex-wrap items-center justify-between gap-4">
                                <div class="flex flex-col gap-0.5">
                                    <span class="text-lg font-medium text-white">{{ __('Good evening, Mateus') }}</span>
                                    <span class="text-sm text-neutral-500">{{ __('Here is where the family stands this month.') }}</span>
                                </div>
                                <flux:badge size="sm">{{ __('Sep 26') }}</flux:badge>
                            </div>
                            <div class="mt-4 grid gap-2 sm:grid-cols-3">
                                <div class="flex min-h-32 flex-col justify-between rounded-xl border border-neutral-800 bg-neutral-900 p-4">
                                    <span class="text-sm text-neutral-500">{{ __('Your balance') }}</span>
                                    <span class="text-2xl font-semibold tabular-nums text-white">R$ {{ money(2480) }}</span>
                                    <span class="text-sm tabular-nums text-green-400">+ R$ {{ money(412) }} {{ __('vs. August') }}</span>
                                </div>
                                <div class="flex min-h-32 flex-col justify-between gap-2 rounded-xl border border-neutral-800 bg-neutral-900 p-4">
                                    <span class="text-sm text-neutral-500">{{ __('Nubank · Credit card') }}</span>
                                    <span class="text-xl font-semibold tabular-nums text-white">R$ {{ money(1204.90) }}</span>
                                    <flux:progress value="42" max="100" />
                                </div>
                                <div class="flex min-h-32 flex-col justify-between rounded-xl border border-neutral-800 bg-neutral-900 p-4">
                                    <span class="text-sm text-neutral-500">{{ __('Next bill') }}</span>
                                    <span class="text-xl font-semibold text-white">{{ __('Rent') }}</span>
                                    <div class="flex items-center gap-2">
                                        <flux:badge color="blue" size="sm">{{ __('Scheduler') }}</flux:badge>
                                        <span class="text-sm tabular-nums text-neutral-300">{{ __('Sep 05') }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-2 flex flex-col gap-3 rounded-xl border border-neutral-800 bg-neutral-900 p-4">
                                <span class="text-lg font-medium text-white">{{ __('Your recent transactions') }}</span>
                                <flux:table>
                                    <flux:table.columns>
                                        <flux:table.column>{{ __('Description') }}</flux:table.column>
                                        <flux:table.column>{{ __('Date') }}</flux:table.column>
                                        <flux:table.column>{{ __('Status') }}</flux:table.column>
                                        <flux:table.column>{{ __('Tag') }}</flux:table.column>
                                        <flux:table.column align="end">{{ __('Amount') }}</flux:table.column>
                                    </flux:table.columns>
                                    <flux:table.rows>
                                        @foreach ($recentTransactions as $transaction)
                                            <flux:table.row wire:key="welcome-tx-{{ $loop->index }}">
                                                <flux:table.cell variant="strong">{{ $transaction['description'] }}</flux:table.cell>
                                                <flux:table.cell>{{ $transaction['date'] }}</flux:table.cell>
                                                <flux:table.cell>
                                                    <flux:badge color="{{ $transaction['status_color'] }}" size="sm">{{ $transaction['status'] }}</flux:badge>
                                                </flux:table.cell>
                                                <flux:table.cell>{{ $transaction['tag'] ?? '—' }}</flux:table.cell>
                                                <flux:table.cell align="end" :class="$transaction['amount'] >= 0 ? 'text-green-400' : 'text-red-400'">
                                                    R$ {{ money($transaction['amount']) }}
                                                </flux:table.cell>
                                            </flux:table.row>
                                        @endforeach
                                    </flux:table.rows>
                                </flux:table>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Every Pix --}}
                <section class="grid items-center gap-12 lg:grid-cols-2">
                    <div class="flex flex-col gap-4">
                        <flux:icon.document-currency-dollar variant="outline" class="size-6 text-white" />
                        <h3 class="text-2xl font-semibold tracking-tight text-white text-balance">{{ __('Every Pix, the moment it happens.') }}</h3>
                        <p class="text-base leading-relaxed text-neutral-300 text-balance">
                            {{ __('A Pix at the bakery is a transaction like any other: a description, a date, a tag and an amount. We mark it Paid, Pending or Overdue, and the month\'s balance moves with it. When a transaction belongs to a bill we already planned, we sync the two so it is only counted once.') }}
                        </p>
                        <div class="flex items-center gap-2">
                            <flux:badge color="green" size="sm">{{ __('Paid') }}</flux:badge>
                            <flux:badge color="zinc" size="sm">{{ __('Pending') }}</flux:badge>
                            <flux:badge color="red" size="sm">{{ __('Overdue') }}</flux:badge>
                        </div>
                    </div>
                    <div class="flex flex-col gap-3 rounded-xl border border-neutral-800 bg-neutral-900 p-4">
                        <div class="flex items-center justify-between gap-4">
                            <span class="text-lg font-medium text-white">{{ __('Add Transaction') }}</span>
                            <flux:badge color="zinc" size="sm">{{ __('Pix') }}</flux:badge>
                        </div>
                        <flux:field>
                            <flux:label>{{ __('Description') }}</flux:label>
                            <flux:input placeholder="{{ __('e.g. Grocery shopping') }}" disabled />
                        </flux:field>
                        <div class="grid grid-cols-2 gap-2">
                            <flux:field>
                                <flux:label>{{ __('Amount') }}</flux:label>
                                <flux:input placeholder="50.00" disabled>
                                    <x-slot:iconTrailing>
                                        <span class="text-sm text-neutral-500">R$</span>
                                    </x-slot:iconTrailing>
                                </flux:input>
                            </flux:field>
                            <flux:field>
                                <flux:label>{{ __('Date') }}</flux:label>
                                <flux:input type="date" value="2026-09-04" disabled />
                            </flux:field>
                        </div>
                        <div class="flex justify-end gap-2 pt-1">
                            <flux:button variant="ghost" size="sm" disabled>{{ __('Cancel') }}</flux:button>
                            <flux:button variant="primary" size="sm" disabled>{{ __('Add Transaction') }}</flux:button>
                        </div>
                    </div>
                </section>

                {{-- Balance chart --}}
                <section class="grid items-center gap-12 lg:grid-cols-2">
                    <div class="flex flex-col gap-3 rounded-xl border border-neutral-800 bg-neutral-900 p-4">
                        <div class="flex items-center justify-between gap-4">
                            <span class="text-lg font-medium text-white">{{ __('Balance') }}</span>
                            <flux:badge size="sm">{{ __('Sep 26') }}</flux:badge>
                        </div>
                        <flux:chart class="aspect-16/8 w-full" :value="$balanceChartData">
                            <flux:chart.viewport class="size-full">
                                <flux:chart.svg>
                                    <defs>
                                        <linearGradient id="welcome-balance-gradient" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="currentColor" stop-opacity="0.5" class="text-green-500" />
                                            <stop offset="100%" stop-color="currentColor" stop-opacity="0" class="text-green-500" />
                                        </linearGradient>
                                    </defs>
                                    <flux:chart.area field="amount" fill="url(#welcome-balance-gradient)" />
                                    <flux:chart.line field="amount" class="text-green-400" />
                                    <flux:chart.axis axis="x" field="date">
                                        <flux:chart.axis.line />
                                    </flux:chart.axis>
                                    <flux:chart.axis axis="y" field="amount">
                                        <flux:chart.axis.line />
                                    </flux:chart.axis>
                                </flux:chart.svg>
                            </flux:chart.viewport>
                        </flux:chart>
                        <div class="flex justify-between border-t border-neutral-800 pt-3">
                            <span class="text-sm text-neutral-500">{{ __('Opened at R$ :amount', ['amount' => money(2068)]) }}</span>
                            <span class="text-sm tabular-nums text-white">{{ __('Today R$ :amount', ['amount' => money(2480)]) }}</span>
                        </div>
                    </div>
                    <div class="flex flex-col gap-4">
                        <flux:icon.calculator variant="outline" class="size-6 text-white" />
                        <h3 class="text-2xl font-semibold tracking-tight text-white text-balance">{{ __('One month at a time, and the one before it.') }}</h3>
                        <p class="text-base leading-relaxed text-neutral-300 text-balance">
                            {{ __('The whole app lives inside a month. We step back to check what August really cost us, forward to see what October already owes, and the balance line redraws for whichever month we are standing in. Scheduled bills can be counted in the totals or left out, so we can look at the money we have and the money we have promised separately.') }}
                        </p>
                        <div class="flex items-center gap-3">
                            <flux:switch checked disabled />
                            <span class="text-sm text-neutral-300">{{ __('Include schedulers in totals') }}</span>
                        </div>
                    </div>
                </section>

                {{-- FAQ --}}
                <section id="faq" class="grid gap-12 lg:grid-cols-[0.9fr_1.3fr]">
                    <h2 class="text-3xl font-semibold tracking-tight text-white">{{ __('Questions we were asked at the kitchen table.') }}</h2>
                    <div class="flex flex-col">
                        @foreach ($faqs as [$question, $answer])
                            <div @class([
                                'flex flex-col gap-1.5 border-t border-neutral-800 py-5',
                                'border-b' => $loop->last,
                            ])>
                                <span class="text-base font-medium text-white">{{ $question }}</span>
                                <span class="text-[15px] leading-relaxed text-neutral-400">{{ $answer }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- Closing CTA --}}
                <section class="relative flex min-h-[280px] items-end overflow-hidden rounded-xl border border-neutral-800">
                    <img src="{{ Vite::asset('resources/images/kelly-sikkema-Oz_J_FXKvIs-unsplash.jpg') }}" alt="A handwritten budget notebook" class="absolute inset-0 size-full object-cover" />
                    <!-- Photo by <a href="https://unsplash.com/@kellysikkema?utm_source=unsplash&utm_medium=referral&utm_content=creditCopyText">Kelly Sikkema</a> on <a href="https://unsplash.com/photos/white-printer-paper-beside-pens-Oz_J_FXKvIs?utm_source=unsplash&utm_medium=referral&utm_content=creditCopyText">Unsplash</a> -->
                    <div class="absolute inset-0 bg-gradient-to-t from-neutral-950/95 via-neutral-950/50 to-neutral-950/10"></div>
                    <div class="relative flex w-full flex-wrap items-end justify-between gap-6 p-8">
                        <div class="flex max-w-md flex-col gap-2">
                            <h2 class="text-2xl font-semibold tracking-tight text-white text-balance">{{ __('It replaced the notebook, not the bank.') }}</h2>
                            <p class="text-[15px] leading-relaxed text-neutral-300">{{ __('If you have your invite code, that is everything you need to see this month with us.') }}</p>
                        </div>
                        <div class="flex gap-2">
                            @auth
                                <flux:button variant="primary" :href="route('home')" wire:navigate>{{ __('Go to Dashboard') }}</flux:button>
                            @else
                                <flux:button variant="primary" :href="route('login')" wire:navigate>{{ __('Sign In') }}</flux:button>
                                <flux:button variant="outline" :href="route('login')" wire:navigate>{{ __('Enter Invite Code') }}</flux:button>
                            @endauth
                        </div>
                    </div>
                </section>

            </main>

            <footer class="border-t border-neutral-800">
                <div class="max-w-6xl mx-auto flex flex-wrap items-center justify-between gap-4 px-6 py-6">
                    <span class="text-sm text-neutral-500">{{ __(':app — a family project. Amounts in R$.', ['app' => config('app.name')]) }}</span>
                    <div class="flex items-center gap-6">
                        <a href="#what" class="text-sm text-neutral-400 hover:text-neutral-100">{{ __('What it is') }}</a>
                        <a href="#inside" class="text-sm text-neutral-400 hover:text-neutral-100">{{ __('Inside the app') }}</a>
                        <a href="#faq" class="text-sm text-neutral-400 hover:text-neutral-100">{{ __('Questions') }}</a>
                    </div>
                </div>
            </footer>
        </div>

        @fluxScripts
    </body>
</html>
