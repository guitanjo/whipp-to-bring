<x-layouts::auth :title="__('Verify sign-in code')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Check your email')" :description="__('Enter the six-digit code we sent to your email address')" />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('login.verify.store') }}" class="flex flex-col gap-6">
            @csrf

            <input type="hidden" name="email" value="{{ $email }}">

            <flux:input
                name="code"
                :label="__('Sign-in code')"
                :value="old('code')"
                type="text"
                inputmode="numeric"
                autocomplete="one-time-code"
                pattern="[0-9]{6}"
                maxlength="6"
                required
                autofocus
            />

            <flux:button variant="primary" type="submit" class="w-full">
                {{ __('Verify and log in') }}
            </flux:button>
        </form>

        <div class="text-sm text-center text-zinc-600 dark:text-zinc-400">
            <a href="{{ route('login') }}">{{ __('Use a different email address') }}</a>
        </div>
    </div>
</x-layouts::auth>