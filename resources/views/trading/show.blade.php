<x-app-layout>
    <x-slot name="title">{{ __('Trading run #:id', ['id' => $trade->id]) }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">{{ __('Trading run #:id', ['id' => $trade->id]) }}</h1>
            <p class="text-xs text-slate-500">{{ __('Requested :when', ['when' => $trade->created_at->timezone($tz)->format('d M Y, H:i')]) }}</p>
        </div>
    </x-slot>

    <x-slot name="actions">
        <a href="{{ route('trading.index') }}"
           class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
            {{ __('Back to queue') }}
        </a>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <!-- The run -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">{{ __('The run') }}</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ __('The customer committed their whole spendable balance when they started this.') }}
                        </p>
                    </div>

                    <x-status-badge :status="$trade->status" />
                </div>

                <dl class="mt-5 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Amount in play') }}</dt>
                        <dd class="mt-1 text-2xl font-bold text-slate-900"><x-money :paise="$trade->amount_paise" /></dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Profit / loss') }}</dt>
                        <dd class="mt-1 text-2xl font-bold">
                            @if ($trade->profit_paise === null)
                                <span class="text-slate-300">&mdash;</span>
                            @else
                                <x-money :paise="$trade->profit_paise" signed />
                            @endif
                        </dd>
                    </div>

                    @if ($trade->started_at)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Started') }}</dt>
                            <dd class="mt-1 text-sm text-slate-900">
                                {{ $trade->started_at->timezone($tz)->format('d M Y, H:i') }}
                                <span class="text-slate-500">&middot; {{ $trade->starter?->name ?? __('Unknown') }}</span>
                            </dd>
                        </div>
                    @endif

                    @if ($trade->completed_at)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Closed') }}</dt>
                            <dd class="mt-1 text-sm text-slate-900">
                                {{ $trade->completed_at->timezone($tz)->format('d M Y, H:i') }}
                                <span class="text-slate-500">&middot; {{ $trade->completer?->name ?? __('Unknown') }}</span>
                            </dd>
                        </div>
                    @endif

                    @if ($trade->returnedPaise() !== null)
                        <div class="sm:col-span-2 border-t border-slate-100 pt-4">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Returned to wallet') }}</dt>
                            <dd class="mt-1 text-lg font-semibold text-slate-900"><x-money :paise="$trade->returnedPaise()" /></dd>
                        </div>
                    @endif

                    @if ($trade->admin_note)
                        <div class="sm:col-span-2 border-t border-slate-100 pt-4">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Note to customer') }}</dt>
                            <dd class="mt-1 text-sm text-slate-900">{{ $trade->admin_note }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            @can(App\Models\Permission::TRADING_MANAGE)
                @if ($trade->status === App\Enums\TradingStatus::Pending)
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h2 class="text-base font-semibold text-slate-900">{{ __('Start trading') }}</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ __('The funds are already held. Starting only records that the run is under way.') }}
                        </p>

                        <form method="POST" action="{{ route('trading.start', $trade) }}" class="mt-5">
                            @csrf
                            <x-primary-button>{{ __('Start this run') }}</x-primary-button>
                        </form>

                        <form method="POST" action="{{ route('trading.reject', $trade) }}"
                              class="mt-6 space-y-4 border-t border-slate-100 pt-6">
                            @csrf

                            <div>
                                <x-input-label for="reject_note" :value="__('Reason for declining')" />
                                <x-text-input id="reject_note" name="admin_note" type="text" class="mt-1 block w-full"
                                              placeholder="{{ __('e.g. Markets closed for the day') }}" />
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ __('The stake goes straight back to the customer as spendable balance.') }}
                                </p>
                                <x-input-error :messages="$errors->get('admin_note')" class="mt-2" />
                            </div>

                            <x-danger-button>{{ __('Decline and release funds') }}</x-danger-button>
                        </form>
                    </div>
                @elseif ($trade->status === App\Enums\TradingStatus::Running)
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h2 class="text-base font-semibold text-slate-900">{{ __('Settle this run') }}</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ __('The stake is released and the profit is credited in one go.') }}
                        </p>

                        <form method="POST" action="{{ route('trading.complete', $trade) }}" class="mt-5 space-y-4">
                            @csrf

                            <div>
                                <x-input-label for="profit" :value="__('Profit or loss (₹)')" />
                                <x-text-input id="profit" name="profit" type="text" inputmode="decimal"
                                              class="mt-1 block w-full sm:w-64"
                                              :value="old('profit')" placeholder="{{ __('e.g. 1250 or -400') }}" />
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ __('Enter a negative number to record a loss. A loss cannot exceed the :stake staked.', ['stake' => $trade->amount()]) }}
                                </p>
                                <x-input-error :messages="$errors->get('profit')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="complete_note" :value="__('Note (optional)')" />
                                <x-text-input id="complete_note" name="admin_note" type="text" class="mt-1 block w-full"
                                              :value="old('admin_note')" />
                                <x-input-error :messages="$errors->get('admin_note')" class="mt-2" />
                            </div>

                            <button type="submit"
                                    class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-500">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                                {{ __('Settle and pay into wallet') }}
                            </button>
                        </form>
                    </div>
                @endif
            @endcan
        </div>

        <x-wallet-summary :user="$trade->user" :wallet="$wallet" />
    </div>
</x-app-layout>
