<div class="flex h-full flex-col bg-slate-900">
    <!-- Brand -->
    <div class="flex h-16 shrink-0 items-center gap-3 px-5">
        <span class="grid h-9 w-9 place-items-center rounded-lg bg-indigo-600 text-sm font-bold text-white">DG</span>
        <span class="text-base font-semibold tracking-tight text-white">Delta Global</span>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
        <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('Menu') }}</p>

        <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
            <x-slot:icon>
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955a1.126 1.126 0 011.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" />
                </svg>
            </x-slot:icon>
            {{ __('Dashboard') }}
        </x-sidebar-link>

        @can('viewAny', App\Models\User::class)
            <x-sidebar-link :href="route('users.index')" :active="request()->routeIs('users.*')">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                    </svg>
                </x-slot:icon>
                {{ __('Users') }}
            </x-sidebar-link>
        @endcan

        @can(App\Models\Permission::ROLES_VIEW)
            <x-sidebar-link :href="route('roles.index')" :active="request()->routeIs('roles.*')">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751A11.959 11.959 0 0112 2.714z" />
                    </svg>
                </x-slot:icon>
                {{ __('Roles & Permissions') }}
            </x-sidebar-link>
        @endcan

        @canany([App\Models\Permission::PAYMENTS_QR_MANAGE, App\Models\Permission::DEPOSITS_VIEW, App\Models\Permission::TRADING_VIEW, App\Models\Permission::WITHDRAWALS_VIEW, App\Models\Permission::WITHDRAWALS_CHARGES_MANAGE])
            <p class="px-3 pb-2 pt-6 text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('Money') }}</p>

            @can(App\Models\Permission::PAYMENTS_QR_MANAGE)
                <x-sidebar-link :href="route('payment-qr.index')" :active="request()->routeIs('payment-qr.*')">
                    <x-slot:icon>
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5zM13.5 14.25h2.25v2.25H13.5zM18 18.75h2.25V21H18zM13.5 18.75h2.25V21H13.5zM18 14.25h2.25v2.25H18z" />
                        </svg>
                    </x-slot:icon>
                    {{ __('Payment QR') }}
                </x-sidebar-link>
            @endcan

            @can(App\Models\Permission::DEPOSITS_VIEW)
                @php($pendingDeposits = App\Models\DepositRequest::pending()->count())

                <x-sidebar-link :href="route('deposits.index')" :active="request()->routeIs('deposits.*')">
                    <x-slot:icon>
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m0 0l-3.75-3.75M12 18l3.75-3.75M3 12a9 9 0 1018 0 9 9 0 00-18 0z" />
                        </svg>
                    </x-slot:icon>
                    {{ __('Deposits') }}

                    @if ($pendingDeposits > 0)
                        <span class="ml-auto rounded-full bg-amber-500/20 px-2 py-0.5 text-xs font-semibold text-amber-300">
                            {{ $pendingDeposits }}
                        </span>
                    @endif
                </x-sidebar-link>
            @endcan

            @can(App\Models\Permission::TRADING_VIEW)
                @php($openTrades = App\Models\TradingRequest::open()->count())

                <x-sidebar-link :href="route('trading.index')" :active="request()->routeIs('trading.*')">
                    <x-slot:icon>
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" />
                        </svg>
                    </x-slot:icon>
                    {{ __('AI Trading') }}

                    @if ($openTrades > 0)
                        <span class="ml-auto rounded-full bg-indigo-500/20 px-2 py-0.5 text-xs font-semibold text-indigo-300">
                            {{ $openTrades }}
                        </span>
                    @endif
                </x-sidebar-link>
            @endcan

            @can(App\Models\Permission::WITHDRAWALS_VIEW)
                @php($openWithdrawals = App\Models\WithdrawalRequest::open()->count())

                <x-sidebar-link :href="route('withdrawals.index')" :active="request()->routeIs('withdrawals.*')">
                    <x-slot:icon>
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18V6m0 0l3.75 3.75M12 6L8.25 9.75M3 12a9 9 0 1018 0 9 9 0 00-18 0z" />
                        </svg>
                    </x-slot:icon>
                    {{ __('Withdrawals') }}

                    @if ($openWithdrawals > 0)
                        <span class="ml-auto rounded-full bg-rose-500/20 px-2 py-0.5 text-xs font-semibold text-rose-300">
                            {{ $openWithdrawals }}
                        </span>
                    @endif
                </x-sidebar-link>
            @endcan

            @can(App\Models\Permission::WITHDRAWALS_CHARGES_MANAGE)
                <x-sidebar-link :href="route('withdrawal-charges.index')" :active="request()->routeIs('withdrawal-charges.*')">
                    <x-slot:icon>
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.905-2.202a48.507 48.507 0 0111.09 0c1.1.145 1.905 1.094 1.905 2.202zM9.75 9h.008v.008H9.75V9zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm4.125 6h.008v.008h-.008V15zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                        </svg>
                    </x-slot:icon>
                    {{ __('Withdrawal Charges') }}
                </x-sidebar-link>
            @endcan
        @endcanany

        @can(App\Models\Permission::EMPLOYEES_VIEW)
            <p class="px-3 pb-2 pt-6 text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('Team') }}</p>

            <x-sidebar-link :href="route('employees.index')" :active="request()->routeIs('employees.*')">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 00-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0112 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 01-.673-.38m0 0A2.18 2.18 0 013 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 013.413-.387m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.894m7.5 0a48.667 48.667 0 00-7.5 0" />
                    </svg>
                </x-slot:icon>
                {{ __('Employees') }}
            </x-sidebar-link>

            <x-sidebar-link :href="route('attendance.index')" :active="request()->routeIs('attendance.*')">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5m-9-6h.008v.008H12v-.008zM12 15h.008v.008H12V15zm0 2.25h.008v.008H12v-.008zM9.75 15h.008v.008H9.75V15zm0 2.25h.008v.008H9.75v-.008zM7.5 15h.008v.008H7.5V15zm0 2.25h.008v.008H7.5v-.008zm6.75-4.5h.008v.008h-.008v-.008zm0 2.25h.008v.008h-.008V15zm0 2.25h.008v.008h-.008v-.008zm2.25-4.5h.008v.008H16.5v-.008zm0 2.25h.008v.008H16.5V15z" />
                    </svg>
                </x-slot:icon>
                {{ __('Attendance') }}
            </x-sidebar-link>
        @endcan

        @canany([App\Models\Permission::SETTINGS_MANAGE, App\Models\Permission::POPUP_QUESTIONS_MANAGE])
            <p class="px-3 pb-2 pt-6 text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('System') }}</p>
        @endcanany

        @can(App\Models\Permission::POPUP_QUESTIONS_MANAGE)
            <x-sidebar-link :href="route('popup-questions.index')" :active="request()->routeIs('popup-questions.*')">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z" />
                    </svg>
                </x-slot:icon>
                {{ __('Questions & Answers') }}
            </x-sidebar-link>
        @endcan

        @can(App\Models\Permission::SETTINGS_MANAGE)
            <x-sidebar-link :href="route('settings.index')" :active="request()->routeIs('settings.*')">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 010 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.216.456a1.125 1.125 0 01-1.37-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 010-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </x-slot:icon>
                {{ __('Settings') }}
            </x-sidebar-link>
        @endcan

        <p class="px-3 pb-2 pt-6 text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('Account') }}</p>

        <x-sidebar-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')">
            <x-slot:icon>
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </x-slot:icon>
            {{ __('My Profile') }}
        </x-sidebar-link>
    </nav>

    <!-- Signed-in user -->
    <div class="shrink-0 border-t border-slate-800 p-3">
        <div class="flex items-center gap-3 rounded-lg px-2 py-2">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-slate-700 text-xs font-semibold text-white">
                {{ auth()->user()->initials() }}
            </span>

            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-white">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs text-slate-400">{{ auth()->user()->roleLabel() }}</p>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        title="{{ __('Log Out') }}"
                        class="rounded-md p-1.5 text-slate-400 transition hover:bg-slate-800 hover:text-white">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                    </svg>
                    <span class="sr-only">{{ __('Log Out') }}</span>
                </button>
            </form>
        </div>
    </div>
</div>
