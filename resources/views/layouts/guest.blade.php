<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'InkNest') }}</title>

    @include('layouts.theme-script')

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|space-grotesk:500,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
</head>

<body class="font-sans antialiased bg-page text-ink">

    <main class="min-h-screen flex flex-col items-center justify-center px-4 py-10">

        {{-- Brand --}}
        <div class="mb-7 text-center">
            <a href="{{ url('/') }}"
               class="inline-flex flex-col items-center gap-2 no-underline">

                <x-application-logo
                    icon-size="64"
                    :show-name="true"
                    :light="true"
                />

                <span class="text-sm text-muted">
                    Write. Share. Connect.
                </span>
            </a>
        </div>

        {{-- Authentication card --}}
        <div class="w-full max-w-md rounded-xl border border-line bg-surface p-6 sm:p-8 shadow-sm">

            {{ $slot }}

        </div>

        <p class="mt-6 text-xs text-muted">
            &copy; {{ date('Y') }} InkNest. All rights reserved.
        </p>

    </main>

</body>
</html>
