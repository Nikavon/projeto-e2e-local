@props(['topic'])

<flux:dropdown position="bottom" align="start">
    <flux:button size="xs" variant="ghost" icon="question-mark-circle" aria-label="{{ __('about.for_users.' . $topic . '.heading') }}" />

    <flux:popover class="flex flex-col gap-2 max-w-xs">
        <flux:heading>{{ __('about.for_users.' . $topic . '.heading') }}</flux:heading>
        @foreach (__('about.for_users.' . $topic . '.paragraphs') as $paragraph)
            <flux:text size="sm">{{ $paragraph }}</flux:text>
        @endforeach
    </flux:popover>
</flux:dropdown>
