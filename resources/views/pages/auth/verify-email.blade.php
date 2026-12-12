<x-layouts::auth :title="__('Email verification')">
    <div class="flex flex-col gap-8">
        <x-auth-header
            :eyebrow="__('Email verification')"
            :title="__('Verify')"
            :accent="__('your email.')"
            :description="__('Please verify your email address by clicking on the link we just emailed to you.')"
        />

        @if (session('status') == 'verification-link-sent')
            <flux:text class="text-center font-medium !dark:text-green-400 !text-green-600">
                {{ __('A new verification link has been sent to the email address you provided during registration.') }}
            </flux:text>
        @elseif (session('status'))
            <x-auth-session-status class="text-center" :status="session('status')" />
        @endif

        <div class="flex flex-col gap-5">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <flux:button type="submit" variant="primary" class="h-12! w-full text-base">
                    {{ __('Resend verification email') }}
                </flux:button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="text-center">
                @csrf
                <flux:button variant="ghost" type="submit" class="text-sm cursor-pointer" data-test="logout-button">
                    {{ __('Log out') }}
                </flux:button>
            </form>
        </div>
    </div>
</x-layouts::auth>
