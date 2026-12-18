<x-app-layout>
    <x-slot name="title">{{ $customer->name }} &mdash; {{ __('wallet') }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">{{ $customer->name }}</h1>
            <p class="text-xs text-slate-500">{{ $customer->email }} &middot; {{ $customer->mobile_number }}</p>
        </div>
    </x-slot>

    <x-slot name="actions">
        <a href="{{ route('users.index') }}"
           class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
            {{ __('Back to users') }}
        </a>
    </x-slot>

    <!-- Balance -->
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">{{ __('Wallet balance') }}</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">
                <x-money :paise="$wallet->balance_paise" />
            </p>
            <p class="mt-2 text-xs text-slate-500">{{ __('Everything the customer owns.') }}</p>
        </div>

        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-amber-700">{{ __('On hold') }}</p>
            <p class="mt-2 text-3xl font-bold text-amber-900">
                <x-money :paise="$wallet->locked_paise" />
            </p>
            <p class="mt-2 text-xs text-amber-800">{{ __('Committed to a trading run or a pending payout.') }}</p>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-emerald-700">{{ __('Available') }}</p>
            <p class="mt-2 text-3xl font-bold text-emerald-900">
                <x-money :paise="$wallet->availablePaise()" />
            </p>
            <p class="mt-2 text-xs text-emerald-800">{{ __('What can still be spent or withdrawn.') }}</p>
        </div>
    </div>

    <!-- What is holding the money -->
    @if ($openTrade || $openWithdrawals->isNotEmpty() || $pendingDeposits > 0)
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">{{ __('Outstanding') }}</h2>

            <ul class="mt-4 space-y-3 text-sm">
                @if ($openTrade)
                    <li class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <x-status-badge :status="$openTrade->status" />
                        <span class="text-slate-600">
                            {{ __('Trading run #:id holds', ['id' => $openTrade->id]) }}
                            <span class="font-semibold text-slate-900">{{ $openTrade->amount() }}</span>
                        </span>
                        <a href="{{ route('trading.show', $openTrade) }}"
                           class="font-medium text-indigo-600 hover:underline">{{ __('Manage') }}</a>
                    </li>
                @endif

                @foreach ($openWithdrawals as $withdrawal)
                    <li class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <x-status-badge :status="$withdrawal->status" />
                        <span class="text-slate-600">
                            {{ __('Withdrawal #:id holds', ['id' => $withdrawal->id]) }}
                            <span class="font-semibold text-slate-900">{{ $withdrawal->amount() }}</span>
                            {{ __('for') }} <span class="font-mono text-xs">{{ $withdrawal->upi_id }}</span>
                        </span>
                        <a href="{{ route('withdrawals.show', $withdrawal) }}"
                           class="font-medium text-indigo-600 hover:underline">{{ __('Review') }}</a>
                    </li>
                @endforeach

                @if ($pendingDeposits > 0)
                    <li class="text-slate-600">
                        {{ trans_choice(':count deposit awaiting verification|:count deposits awaiting verification', $pendingDeposits, ['count' => $pendingDeposits]) }}
                        &mdash;
                        <a href="{{ route('deposits.index') }}"
                           class="font-medium text-indigo-600 hover:underline">{{ __('open the queue') }}</a>
                    </li>
                @endif
            </ul>
        </div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <!-- Ledger -->
        <div class="lg:col-span-2">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="text-base font-semibold text-slate-900">{{ __('Transaction history') }}</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ __('Every movement, newest first. Entries are never edited — a correction is a new line.') }}
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('When') }}</th>
                                <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('What') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Amount') }}</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Balance after') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @forelse ($transactions as $entry)
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                        {{ $entry->created_at->timezone($tz)->format('d M Y') }}
                                        <span class="block text-xs text-slate-400">{{ $entry->created_at->timezone($tz)->format('H:i') }}</span>
                                    </td>

                                    <td class="px-6 py-4">
                                        <p class="text-sm font-medium text-slate-900">{{ $entry->label() }}</p>

                                        @if ($entry->description)
                                            <p class="text-xs text-slate-500">{{ $entry->description }}</p>
                                        @endif

                                        @if ($entry->performer)
                                            <p class="text-xs text-slate-400">{{ __('by :name', ['name' => $entry->performer->name]) }}</p>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-semibold">
                                        @if ($entry->amount_paise !== 0)
                                            <x-money :paise="$entry->amount_paise" signed />
                                        @else
                                            {{-- A pure hold or release: the balance itself did not move. --}}
                                            <span class="text-xs font-normal text-amber-700">
                                                {{ $entry->locked_delta_paise > 0 ? __('held') : __('released') }}
                                                <x-money :paise="abs($entry->locked_delta_paise)" />
                                            </span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm text-slate-600">
                                        <x-money :paise="$entry->balance_after_paise" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-16 text-center">
                                        <p class="text-sm font-medium text-slate-900">{{ __('Nothing has moved yet') }}</p>
                                        <p class="mt-1 text-sm text-slate-500">
                                            {{ __('This wallet has had no deposits, trades or payouts.') }}
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($transactions->hasPages())
                    <div class="border-t border-slate-200 px-4 py-3">
                        {{ $transactions->links() }}
                    </div>
                @endif
            </div>
        </div>

        {{-- Adjust this wallet --}}
        @can(App\Models\Permission::WALLET_ADJUST)
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">{{ __('Adjust this wallet') }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('For corrections and goodwill payments. Trading profit belongs on the trading run and a deposit on the deposit itself, so the ledger keeps explaining itself.') }}
                </p>

                <form method="POST" action="{{ route('wallets.adjust', $customer) }}" class="mt-5 space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="direction" :value="__('Direction')" />
                        <select id="direction" name="direction"
                                class="mt-1 block w-full rounded-lg border-slate-300 text-sm text-slate-700 shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30">
                            <option value="credit" @selected(old('direction', 'credit') === 'credit')>{{ __('Add money to the wallet') }}</option>
                            <option value="debit" @selected(old('direction') === 'debit')>{{ __('Take money out') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get('direction')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="amount" :value="__('Amount (₹)')" />
                        <x-text-input id="amount" name="amount" type="text" inputmode="decimal"
                                      class="mt-1 block w-full" :value="old('amount')"
                                      placeholder="{{ __('e.g. 2500 or 2500.50') }}" />
                        <p class="mt-1 text-xs text-slate-500">
                            {{ __('A debit can only reach the :available available — held money cannot be taken.', ['available' => \App\Support\Money::format($wallet->availablePaise())]) }}
                        </p>
                        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="title" :value="__('Title')" />
                        <x-text-input id="title" name="title" type="text" maxlength="120" class="mt-1 block w-full"
                                      :value="old('title')" list="title-suggestions"
                                      placeholder="{{ __('e.g. Diwali bonus') }}" />
                        <datalist id="title-suggestions">
                            @foreach($recentTitles ?? [] as $item)
                                <option value="{{ $item }}">{{ $item }}</option>
                            @endforeach
                        </datalist>
                        @if(!empty($recentTitles) && $recentTitles->isNotEmpty())
                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                <span class="text-xs font-medium text-slate-400 mr-0.5">{{ __('Recent choices:') }}</span>
                                @foreach($recentTitles as $item)
                                    <button type="button"
                                            onclick="const el = document.getElementById('title'); el.value = @js($item); el.dispatchEvent(new Event('input'));"
                                            class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700 active:scale-95 cursor-pointer">
                                        {{ $item }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        <p class="mt-1 text-xs text-slate-500">{{ __('The headline shown on the ledger and in the customer\'s app.') }}</p>
                        <x-input-error :messages="$errors->get('title')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="reason" :value="__('Reason')" />
                        <x-text-input id="reason" name="reason" type="text" class="mt-1 block w-full"
                                      :value="old('reason')" list="reason-suggestions"
                                      placeholder="{{ __('e.g. Refund for duplicate UTR123456') }}" />
                        <datalist id="reason-suggestions">
                            @foreach($recentReasons ?? [] as $item)
                                <option value="{{ $item }}">{{ $item }}</option>
                            @endforeach
                        </datalist>
                        @if(!empty($recentReasons) && $recentReasons->isNotEmpty())
                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                <span class="text-xs font-medium text-slate-400 mr-0.5">{{ __('Recent choices:') }}</span>
                                @foreach($recentReasons as $item)
                                    <button type="button"
                                            onclick="const el = document.getElementById('reason'); el.value = @js($item); el.dispatchEvent(new Event('input'));"
                                            class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700 active:scale-95 cursor-pointer">
                                        {{ $item }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        <p class="mt-1 text-xs text-slate-500">{{ __('Shown on the ledger, against your name.') }}</p>
                        <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                    </div>

                    <x-primary-button>{{ __('Apply adjustment') }}</x-primary-button>
                </form>
            </div>
        @else
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">{{ __('Read-only') }}</h2>
                <p class="mt-2 text-sm text-slate-600">
                    {{ __('You can read this wallet but not move money in it. Ask an administrator to make an adjustment.') }}
                </p>
            </div>
        @endcan
    </div>
</x-app-layout>
