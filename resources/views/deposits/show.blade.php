<x-app-layout>
    <x-slot name="title">{{ __('Deposit #:id', ['id' => $deposit->id]) }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">{{ __('Deposit #:id', ['id' => $deposit->id]) }}</h1>
            <p class="text-xs text-slate-500">{{ $deposit->created_at->timezone($tz)->format('d M Y, H:i') }}</p>
        </div>
    </x-slot>

    <x-slot name="actions">
        <a href="{{ route('deposits.index') }}"
           class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
            {{ __('Back to queue') }}
        </a>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <!-- What the customer submitted -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">{{ __('Payment details') }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ __('Check these against the bank statement before approving.') }}</p>
                    </div>

                    <x-status-badge :status="$deposit->status" />
                </div>

                <dl class="mt-5 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Amount claimed') }}</dt>
                        <dd class="mt-1 text-2xl font-bold text-slate-900"><x-money :paise="$deposit->amount_paise" /></dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Reference / UTR') }}</dt>
                        <dd class="mt-1 break-all font-mono text-sm text-slate-900">{{ $deposit->reference ?: __('Not given') }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Paid from') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900">
                            {{ $deposit->payer_name ?: __('Not given') }}
                            @if ($deposit->payer_upi_id)
                                <span class="block text-slate-500">{{ $deposit->payer_upi_id }}</span>
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Paid at') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900">
                            {{ $deposit->paid_at?->format('d M Y') ?: __('Not given') }}
                        </dd>
                    </div>

                    @if ($deposit->paymentQrCode)
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Paid against') }}</dt>
                            <dd class="mt-1 text-sm text-slate-900">
                                {{ $deposit->paymentQrCode->label ?: __('QR #:id', ['id' => $deposit->paymentQrCode->id]) }}
                                @if ($deposit->paymentQrCode->upi_id)
                                    <span class="text-slate-500">&middot; {{ $deposit->paymentQrCode->upi_id }}</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>

                @if ($deposit->screenshot_path)
                    <div class="mt-5 border-t border-slate-100 pt-5">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Proof of payment') }}</p>
                        <a href="{{ $deposit->screenshotUrl() }}" target="_blank" rel="noopener">
                            <img src="{{ $deposit->screenshotUrl() }}"
                                 alt="{{ __('Payment screenshot') }}"
                                 class="mt-3 max-h-96 rounded-xl border border-slate-200">
                        </a>
                    </div>
                @endif
            </div>

            <!-- Outcome -->
            @if ($deposit->status->isPending())
                @can(App\Models\Permission::DEPOSITS_REVIEW)
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h2 class="text-base font-semibold text-slate-900">{{ __('Verify this payment') }}</h2>

                        <form method="POST" action="{{ route('deposits.approve', $deposit) }}" class="mt-5 space-y-4">
                            @csrf

                            <div>
                                <x-input-label for="amount" :value="__('Amount to credit (₹)')" />
                                <x-text-input id="amount" name="amount" type="text" inputmode="decimal"
                                              class="mt-1 block w-full sm:w-64"
                                              :value="old('amount', \App\Support\Money::toRupees($deposit->amount_paise))" />
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ __('Prefilled with what the customer claimed. Change it to whatever actually landed.') }}
                                </p>
                                <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="title" :value="__('Title (optional)')" />
                                <x-text-input id="title" name="title" type="text" maxlength="120" class="mt-1 block w-full"
                                              :value="old('title')" list="deposit-title-suggestions"
                                              placeholder="{{ __('e.g. Deposit approved') }}" />
                                <datalist id="deposit-title-suggestions">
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
                                <p class="mt-1 text-xs text-slate-500">{{ __('The headline shown on the ledger and in the customer\'s app (defaults to Deposit approved).') }}</p>
                                <x-input-error :messages="$errors->get('title')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="approve_note" :value="__('Reason / Note (optional)')" />
                                <x-text-input id="approve_note" name="admin_note" type="text" class="mt-1 block w-full"
                                              :value="old('admin_note')" list="deposit-note-suggestions"
                                              placeholder="{{ __('e.g. Matched against ICICI statement 14:22') }}" />
                                <datalist id="deposit-note-suggestions">
                                    @foreach($recentNotes ?? [] as $item)
                                        <option value="{{ $item }}">{{ $item }}</option>
                                    @endforeach
                                </datalist>
                                @if(!empty($recentNotes) && $recentNotes->isNotEmpty())
                                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                        <span class="text-xs font-medium text-slate-400 mr-0.5">{{ __('Recent choices:') }}</span>
                                        @foreach($recentNotes as $item)
                                            <button type="button"
                                                    onclick="const el = document.getElementById('approve_note'); el.value = @js($item); el.dispatchEvent(new Event('input'));"
                                                    class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700 active:scale-95 cursor-pointer">
                                                {{ $item }}
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                                <x-input-error :messages="$errors->get('admin_note')" class="mt-2" />
                            </div>

                            <button type="submit"
                                    class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-500">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                                {{ __('Approve and credit wallet') }}
                            </button>
                        </form>

                        <form method="POST" action="{{ route('deposits.reject', $deposit) }}"
                              class="mt-6 space-y-4 border-t border-slate-100 pt-6">
                            @csrf

                            <div>
                                <x-input-label for="reject_note" :value="__('Reason for rejecting')" />
                                <x-text-input id="reject_note" name="admin_note" type="text" class="mt-1 block w-full"
                                              list="deposit-reject-suggestions"
                                              placeholder="{{ __('e.g. No matching payment found for this reference') }}" />
                                <datalist id="deposit-reject-suggestions">
                                    @foreach($recentNotes ?? [] as $item)
                                        <option value="{{ $item }}">{{ $item }}</option>
                                    @endforeach
                                </datalist>
                                @if(!empty($recentNotes) && $recentNotes->isNotEmpty())
                                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                        <span class="text-xs font-medium text-slate-400 mr-0.5">{{ __('Recent choices:') }}</span>
                                        @foreach($recentNotes as $item)
                                            <button type="button"
                                                    onclick="const el = document.getElementById('reject_note'); el.value = @js($item); el.dispatchEvent(new Event('input'));"
                                                    class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-700 transition hover:border-red-300 hover:bg-red-50 hover:text-red-700 active:scale-95 cursor-pointer">
                                                {{ $item }}
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                                <x-input-error :messages="$errors->get('admin_note')" class="mt-2" />
                            </div>

                            <x-danger-button>{{ __('Reject payment') }}</x-danger-button>
                        </form>
                    </div>
                @endcan
            @else
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-900">{{ __('Outcome') }}</h2>

                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">{{ __('Decision') }}</dt>
                            <dd><x-status-badge :status="$deposit->status" /></dd>
                        </div>

                        @if ($deposit->credited_paise !== null)
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-500">{{ __('Credited') }}</dt>
                                <dd class="font-semibold text-slate-900"><x-money :paise="$deposit->credited_paise" /></dd>
                            </div>
                        @endif

                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">{{ __('Reviewed by') }}</dt>
                            <dd class="text-slate-900">
                                {{ $deposit->reviewer?->name ?? __('Unknown') }}
                                <span class="text-slate-500">&middot; {{ $deposit->reviewed_at?->timezone($tz)->format('d M Y, H:i') }}</span>
                            </dd>
                        </div>

                        @if ($deposit->admin_note)
                            <div class="border-t border-slate-100 pt-3">
                                <dt class="text-slate-500">{{ __('Note to customer') }}</dt>
                                <dd class="mt-1 text-slate-900">{{ $deposit->admin_note }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            @endif
        </div>

        <x-wallet-summary :user="$deposit->user" :wallet="$wallet" />
    </div>
</x-app-layout>
