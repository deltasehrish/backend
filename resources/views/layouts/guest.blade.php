<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Delta Global') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Tailwind CSS & Alpine CDN -->
        <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
        <style type="text/tailwindcss">
            [x-cloak] { display: none !important; }
        </style>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-full font-sans antialiased">
        <div class="flex min-h-full">
            <!-- Brand panel -->
            <div class="relative hidden w-1/2 flex-col justify-between bg-slate-900 p-12 lg:flex">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 place-items-center rounded-lg bg-indigo-600 text-sm font-bold text-white">DG</span>
                    <span class="text-lg font-semibold tracking-tight text-white">Delta Global</span>
                </div>

                <div class="relative">
                    <h1 class="text-4xl font-bold leading-tight tracking-tight text-white">
                        {{ __('Admin Panel') }}
                    </h1>
                    <p class="mt-4 max-w-md text-base leading-relaxed text-slate-400">
                        {{ __('Manage your team, their roles and their access from one place.') }}
                    </p>
                </div>

                <p class="text-xs text-slate-600">
                    &copy; {{ date('Y') }} Delta Global. {{ __('All rights reserved.') }}
                </p>

                <!-- Decorative glow -->
                <div class="pointer-events-none absolute -bottom-32 -left-32 h-96 w-96 rounded-full bg-indigo-600/20 blur-3xl"></div>
            </div>

            <!-- Form panel -->
            <div class="flex w-full items-center justify-center bg-slate-50 px-6 py-12 lg:w-1/2">
                <div class="w-full max-w-md">
                    <div class="mb-8 flex items-center gap-3 lg:hidden">
                        <span class="grid h-10 w-10 place-items-center rounded-lg bg-indigo-600 text-sm font-bold text-white">DG</span>
                        <span class="text-lg font-semibold tracking-tight text-slate-900">Delta Global</span>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
