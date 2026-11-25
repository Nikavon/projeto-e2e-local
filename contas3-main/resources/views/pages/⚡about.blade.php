<?php

use Livewire\Component;
use Livewire\Attributes\Title;

new #[Title('About')] class extends Component {
    public array $forUsersTopics = [
        'families',
        'accounts',
        'transactions',
        'schedulers',
        'plannings',
        'home',
        'year',
        'year_by_account',
        'settings',
    ];

    public array $forDevelopersTopics = [
        'user_registration',
        'database_structure',
        'database_enums',
        'transaction_amount_sign',
        'credit_card_debit_date',
        'scheduled_transactions',
        'monthly_balance_calculation',
        'year_aggregation',
        'code_structure',
    ];
}; ?>

<main class="grid grid-cols-12 gap-4">
    <flux:heading size="xl" class="col-span-12">{{ __('about.title', ['app' => config('app.name')]) }}</flux:heading>
    <flux:text class="col-span-12" variant="subtle">
        {{ __('about.subtitle', ['app' => config('app.name')]) }}
    </flux:text>

    <flux:separator class="col-span-12" />

    <div class="col-span-12 flex flex-col gap-8 lg:col-span-9">
        <section id="for-users" class="flex flex-col gap-4">
            <flux:heading size="lg">{{ __('about.for_users.heading') }}</flux:heading>

            @foreach ($forUsersTopics as $topic)
                <div id="{{ str_replace('_', '-', $topic) }}" class="flex flex-col gap-1">
                    <flux:heading variant="strong">{{ __("about.for_users.$topic.heading") }}</flux:heading>
                    @foreach (__("about.for_users.$topic.paragraphs") as $paragraph)
                        <flux:text>{{ $paragraph }}</flux:text>
                    @endforeach
                </div>
            @endforeach
        </section>

        @if (auth()->user()->is_admin)
            <flux:separator />

            <section id="for-developers" class="flex flex-col gap-4">
                <div class="flex items-center gap-2">
                    <flux:heading size="lg">{{ __('about.for_developers.heading') }}</flux:heading>
                    <flux:badge variant="info" size="sm">{{ __('about.for_developers.badge') }}</flux:badge>
                </div>

                @foreach ($forDevelopersTopics as $topic)
                    <div id="{{ str_replace('_', '-', $topic) }}" class="flex flex-col gap-1">
                        <flux:heading variant="strong">{{ __("about.for_developers.$topic.heading") }}</flux:heading>
                        @foreach (__("about.for_developers.$topic.paragraphs") as $paragraph)
                            <flux:text>{{ $paragraph }}</flux:text>
                        @endforeach
                    </div>
                @endforeach
            </section>
        @endif
    </div>

    <nav class="col-span-12 lg:col-span-3">
        <div class="flex flex-col gap-1 rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800 lg:sticky lg:top-6">
            <flux:text size="sm" variant="subtle" class="px-3 pb-1">{{ __('about.on_this_page') }}</flux:text>

            <flux:navlist>
                <flux:navlist.item href="#for-users" class="font-medium!">{{ __('about.for_users.heading') }}</flux:navlist.item>
                @foreach ($forUsersTopics as $topic)
                    <flux:navlist.item href="#{{ str_replace('_', '-', $topic) }}" class="ps-6!">
                        {{ __("about.for_users.$topic.heading") }}
                    </flux:navlist.item>
                @endforeach

                @if (auth()->user()->is_admin)
                    <flux:separator class="my-2" />

                    <flux:navlist.item href="#for-developers" class="font-medium!">{{ __('about.for_developers.heading') }}</flux:navlist.item>
                    @foreach ($forDevelopersTopics as $topic)
                        <flux:navlist.item href="#{{ str_replace('_', '-', $topic) }}" class="ps-6!">
                            {{ __("about.for_developers.$topic.heading") }}
                        </flux:navlist.item>
                    @endforeach
                @endif
            </flux:navlist>
        </div>
    </nav>
</main>
