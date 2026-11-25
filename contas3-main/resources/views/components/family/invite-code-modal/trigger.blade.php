@props(['name'])

@php
$attributes = $attributes->merge([
    'class' => 'flex',
]);
@endphp

<flux:modal.trigger {{ $attributes }} :$name>
    <flux:button class="flex-1" size="sm">
        {{ __('Invite code') }}
    </flux:button>
</flux:modal.trigger>
