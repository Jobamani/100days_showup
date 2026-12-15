<x-guest-layout>

    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold text-ink">
            Create your account
        </h1>

        <p class="mt-1 text-sm text-muted">
            Join InkNest and start sharing your ideas.
        </p>
    </div>

    <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
        @csrf

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1.5 w-full"
                type="text" name="name" :value="old('name')"
                required autofocus autocomplete="name"
                placeholder="Your name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1.5 w-full"
                type="email" name="email" :value="old('email')"
                required autocomplete="username"
                placeholder="you@example.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="bio" :value="__('Bio')" />
            <x-textarea id="bio" name="bio"
                class="block mt-1.5 w-full"
                placeholder="Tell the community a little about yourself...">{{ old('bio') }}</x-textarea>
            <x-input-error :messages="$errors->get('bio')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="avatar" :value="__('Profile picture')" />

            <input
                id="avatar"
                name="avatar"
                type="file"
                accept="image/*"
                class="block mt-1.5 w-full text-sm text-muted
                       file:me-4 file:rounded-md file:border-0
                       file:bg-accent-fill file:px-4 file:py-2
                       file:text-sm file:font-semibold file:text-white
                       hover:file:bg-accent-hover"
            />

            <p class="mt-1 text-xs text-muted">
                Optional. Choose an image for your profile.
            </p>

            <x-input-error :messages="$errors->get('avatar')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="block mt-1.5 w-full"
                type="password" name="password" required
                autocomplete="new-password"
                placeholder="Create a password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm password')" />
            <x-text-input id="password_confirmation" class="block mt-1.5 w-full"
                type="password" name="password_confirmation"
                required autocomplete="new-password"
                placeholder="Confirm your password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <x-primary-button class="w-full justify-center mt-6">
            {{ __('Create account') }}
        </x-primary-button>
    </form>

    <div class="mt-6 pt-5 border-t border-line text-center">
        <p class="text-sm text-muted">
            Already have an account?

            <a href="{{ route('login') }}"
               class="font-semibold text-accent hover:underline">
                Log in
            </a>
        </p>
    </div>

</x-guest-layout>

