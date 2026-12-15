<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>
        @include('layouts.theme-script')

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])   
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">    
    </head>
        <body class="font-sans antialiased bg-page text-ink">
            <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0">                
            <div>
                <a href="{{ url('/') }}" class="flex flex-col items-center gap-2 no-underline">
                    <x-application-logo icon-size="64" />

                    <span class="text-sm text-muted">
                        Write. Share. Connect.
                    </span>
                </a>
            </div>

                <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-surface border border-line shadow-sm overflow-hidden sm:rounded-lg">
                    {{ $slot }}
                </div>
            </div>
       </body>
</html>
