<x-guest-layout>

    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold text-ink">
            Welcome back
        </h1>

        <p class="mt-1 text-sm text-muted">
            Sign in to continue your InkNest journey.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email address')" />

            <x-text-input
                id="email"
                class="block mt-1.5 w-full"
                type="email"
                name="email"
                :value="old('email')"
                required
                autofocus
                autocomplete="username"
                placeholder="you@example.com"
            />

            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-5">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input
                id="password"
                class="block mt-1.5 w-full"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="Enter your password"
            />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between mt-5">
            <label for="remember_me" class="inline-flex items-center">
                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    class="rounded border-line bg-surface text-accent-fill shadow-sm focus:ring-accent"
                >

                <span class="ms-2 text-sm text-muted">
                    {{ __('Remember me') }}
                </span>
            </label>

            @if (Route::has('password.request'))
                <a
                    href="{{ route('password.request') }}"
                    class="text-sm text-accent hover:underline"
                >
                    Forgot password?
                </a>
            @endif
        </div>

        <x-primary-button class="w-full justify-center mt-6">
            {{ __('Log in') }}
        </x-primary-button>
    </form>

    <div class="mt-6 pt-5 border-t border-line text-center">
        <p class="text-sm text-muted">
            New to InkNest?

            <a href="{{ route('register') }}"
               class="font-semibold text-accent hover:underline">
                Create an account
            </a>
        </p>
    </div>

</x-guest-layout>
