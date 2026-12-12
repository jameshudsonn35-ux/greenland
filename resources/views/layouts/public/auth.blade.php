@props(['auth', 'block' => false])

@if ($auth['check'])
    <flux:button :href="$auth['dashboard_url']" variant="primary" @class(['w-full' => $block])>
        {{ __('Dashboard') }}
    </flux:button>
@else
    @if ($auth['login_url'])
        <flux:button :href="$auth['login_url']" variant="ghost" @class(['w-full' => $block])>
            {{ __('Sign in') }}
        </flux:button>
    @endif

    @if ($auth['register_url'])
        <flux:button :href="$auth['register_url']" variant="primary" @class(['w-full' => $block])>
            {{ __('Create account') }}
        </flux:button>
    @endif
@endif