<x-app-layout>
    <x-slot name="title">{{ __('Dashboard') }}</x-slot>

    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">{{ __('Dashboard') }}</h1>
    </x-slot>

    <!-- Greeting -->
    <div class="relative overflow-hidden rounded-2xl bg-slate-900 px-6 py-8 sm:px-8">
        <div class="relative">
            <p class="text-sm font-medium text-indigo-400">{{ now($tz)->format('l, j F Y') }}</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-white">
                {{ __('Welcome back, :name', ['name' => auth()->user()->name]) }}
            </h2>
            <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-400">
                {{ __('Signed in as') }}
                @forelse (auth()->user()->roles as $role)
                    <x-role-badge :role="$role" />
                @empty
                    <span class="text-slate-500">{{ __('no role assigned') }}</span>
                @endforelse
            </p>
        </div>

        <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-indigo-600/20 blur-3xl"></div>
    </div>

    <!-- Stats -->
    @can('viewAny', App\Models\User::class)
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($stats as $stat)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                            <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $stat['value'] }}</p>
                        </div>

                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg {{ $stat['tone'] }}">
                            {!! $stat['icon'] !!}
                        </span>
                    </div>

                    <p class="mt-3 text-xs text-slate-500">{{ $stat['hint'] }}</p>
                </div>
            @endforeach
        </div>
    @endcan

    <!-- Work waiting on an admin -->
    @if ($queues)
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($queues as $queue)
                <a href="{{ $queue['href'] }}"
                   class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300 hover:shadow">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-slate-500">{{ $queue['label'] }}</p>
                            <p class="mt-2 text-3xl font-bold tracking-tight {{ $queue['value'] > 0 ? 'text-slate-900' : 'text-slate-300' }}">
                                {{ $queue['value'] }}
                            </p>
                        </div>

                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg {{ $queue['tone'] }}">
                            <svg class="h-5 w-5 transition group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </span>
                    </div>

                    <p class="mt-3 text-xs text-slate-500">{{ $queue['hint'] }}</p>
                </a>
            @endforeach
        </div>
    @endif

    <!-- Customer money -->
    @if ($money)
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-base font-semibold text-slate-900">{{ __('Customer wallets') }}</h3>
            <p class="mt-1 text-sm text-slate-500">{{ __('Across every account on the platform.') }}</p>

            <dl class="mt-5 grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl bg-slate-50 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Total held') }}</dt>
                    <dd class="mt-1 text-2xl font-bold tabular-nums text-slate-900">{{ $money['balance'] }}</dd>
                </div>

                <div class="rounded-xl bg-amber-50 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-amber-700">{{ __('On hold') }}</dt>
                    <dd class="mt-1 text-2xl font-bold tabular-nums text-amber-900">{{ $money['locked'] }}</dd>
                </div>

                <div class="rounded-xl bg-emerald-50 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-emerald-700">{{ __('Spendable') }}</dt>
                    <dd class="mt-1 text-2xl font-bold tabular-nums text-emerald-900">{{ $money['available'] }}</dd>
                </div>
            </dl>
        </div>
    @endif

    <!-- Quick actions -->
    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-base font-semibold text-slate-900">{{ __('Quick actions') }}</h3>
            <p class="mt-1 text-sm text-slate-500">{{ __('Common tasks for your role.') }}</p>

            <div class="mt-4 flex flex-wrap gap-2">
                @can('create', App\Models\User::class)
                    <a href="{{ route('users.create') }}"
                       class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ __('Add user') }}
                    </a>
                @endcan

                @can('viewAny', App\Models\User::class)
                    <a href="{{ route('users.index') }}"
                       class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                        {{ __('Browse users') }}
                    </a>
                @endcan

                <a href="{{ route('profile.edit') }}"
                   class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                    {{ __('Edit my profile') }}
                </a>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-base font-semibold text-slate-900">{{ __('What you can do') }}</h3>
            <p class="mt-1 text-sm text-slate-500">{{ __('Your permissions come from the roles assigned to you.') }}</p>

            @php($permissions = auth()->user()->allPermissions())

            <ul class="mt-4 space-y-3">
                @forelse (auth()->user()->roles as $role)
                    <li class="flex items-start gap-3">
                        <x-role-badge :role="$role" class="mt-0.5 shrink-0" />
                        <span class="text-sm text-slate-600">{{ $role->description }}</span>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">
                        {{ __('You have no roles assigned, so you can only reach the dashboard and your own profile.') }}
                    </li>
                @endforelse
            </ul>

            @if ($permissions->isNotEmpty())
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Granted permissions') }}</p>

                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach ($permissions as $permission)
                            <span class="inline-flex items-center gap-1 rounded-md bg-slate-50 px-2 py-1 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-200">
                                <svg class="h-3 w-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                                {{ $permission->label }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
