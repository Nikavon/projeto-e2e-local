@props(['name', 'invite_code'])

<flux:modal {{ $attributes }} :$name>
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Invite code') }}</flux:heading>
            <flux:text class="mt-2">
                {{ __('Share this code with people you want to invite to your family.') }}
            </flux:text>
        </div>
        <flux:input class="w-full" :value="$invite_code" variant="filled" readonly copyable />
    </div>
</flux:modal>
