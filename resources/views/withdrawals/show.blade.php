<x-app-layout>
    <x-slot name="title">{{ __('Withdrawal #:id', ['id' => $withdrawal->id]) }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">{{ __('Withdrawal #:id', ['id' => $withdrawal->id]) }}</h1>
            <p class="text-xs text-slate-500">{{ __('Requested :when', ['when' => $withdrawal->created_at->timezone($tz)->format('d M Y, H:i')]) }}</p>
        </div>
    </x-slot>

    <x-slot name="actions">
        <a href="{{ route('withdrawals.index') }}"
           class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
            {{ __('Back to queue') }}
        </a>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <!-- Payout details -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">{{ __('Payout details') }}</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ __('Captured on the form, so they stay fixed even if the customer edits their profile.') }}
                        </p>
                    </div>

                    <x-status-badge :status="$withdrawal->status" />
                </div>

                <dl class="mt-5 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Amount to send') }}</dt>
                        <dd class="mt-1 text-3xl font-bold text-slate-900"><x-money :paise="$withdrawal->amount_paise" /></dd>
                    </div>

                    <div class="sm:col-span-2 rounded-xl bg-slate-50 p-4">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('UPI ID') }}</dt>
                        <dd class="mt-1 break-all font-mono text-base font-semibold text-slate-900">{{ $withdrawal->upi_id }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Name') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900">{{ $withdrawal->name }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Mobile') }}</dt>
                        <dd class="mt-1 text-sm text-slate-900">{{ $withdrawal->mobile_number }}</dd>
                    </div>

                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Email') }}</dt>
                        <dd class="mt-1 break-all text-sm text-slate-900">{{ $withdrawal->email }}</dd>
                    </div>

                    @if ($withdrawal->approved_at)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Approved') }}</dt>
                            <dd class="mt-1 text-sm text-slate-900">
                                {{ $withdrawal->approved_at->timezone($tz)->format('d M Y, H:i') }}
                                <span class="text-slate-500">&middot; {{ $withdrawal->approver?->name ?? __('Unknown') }}</span>
                            </dd>
                        </div>
                    @endif

                    @if ($withdrawal->paid_at)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Paid') }}</dt>
                            <dd class="mt-1 text-sm text-slate-900">
                                {{ $withdrawal->paid_at->timezone($tz)->format('d M Y, H:i') }}
                                <span class="text-slate-500">&middot; {{ $withdrawal->payer?->name ?? __('Unknown') }}</span>
                            </dd>
                        </div>
                    @endif

                    @if ($withdrawal->payment_reference)
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Transfer reference') }}</dt>
                            <dd class="mt-1 break-all font-mono text-sm text-slate-900">{{ $withdrawal->payment_reference }}</dd>
                        </div>
                    @endif

                    @if ($withdrawal->admin_note)
                        <div class="sm:col-span-2 border-t border-slate-100 pt-4">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Note to customer') }}</dt>
                            <dd class="mt-1 text-sm text-slate-900">{{ $withdrawal->admin_note }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            <!-- Charges paid before the payout was accepted -->
            @if ($withdrawal->chargePayments->isNotEmpty())
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">{{ __('Charges paid') }}</h2>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ __('Paid into the charge QR codes, not deducted from the payout above. Check each against the statement.') }}
                            </p>
                        </div>

                        <div class="shrink-0 text-right">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Total') }}</p>
                            <p class="text-xl font-bold text-slate-900">
                                <x-money :paise="$withdrawal->charge_total_paise" />
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 space-y-3 border-t border-slate-100 pt-5">
                        @foreach ($withdrawal->chargePayments as $payment)
                            <div class="rounded-xl border border-slate-200 p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-sm font-semibold text-slate-900">{{ $payment->title }}</h3>
                                            <x-status-badge :status="$payment->status" />
                                        </div>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            {{ $payment->rule }}
                                            @if ($payment->upi_id)
                                                &middot; <span class="font-mono">{{ $payment->upi_id }}</span>
                                            @endif
                                        </p>
                                    </div>

                                    <p class="shrink-0 text-lg font-bold text-slate-900">
                                        <x-money :paise="$payment->amount_paise" />
                                    </p>
                                </div>

                                <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('UTR / reference') }}</dt>
                                        <dd class="mt-0.5 break-all font-mono text-sm text-slate-900">
                                            {{ $payment->reference ?: __('Not given') }}
                                        </dd>
                                    </div>

                                    @if ($payment->payer_name)
                                        <div>
                                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Paid by') }}</dt>
                                            <dd class="mt-0.5 text-sm text-slate-900">{{ $payment->payer_name }}</dd>
                                        </div>
                                    @endif

                                    @if ($payment->payer_upi_id)
                                        <div>
                                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Paid from') }}</dt>
                                            <dd class="mt-0.5 break-all font-mono text-sm text-slate-900">{{ $payment->payer_upi_id }}</dd>
                                        </div>
                                    @endif

                                    @if ($payment->paid_at)
                                        <div>
                                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Paid on') }}</dt>
                                            <dd class="mt-0.5 text-sm text-slate-900">{{ $payment->paid_at->format('d M Y') }}</dd>
                                        </div>
                                    @endif

                                    @if ($payment->screenshotUrl())
                                        <div>
                                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Screenshot') }}</dt>
                                            <dd class="mt-0.5">
                                                <a href="{{ $payment->screenshotUrl() }}" target="_blank" rel="noopener"
                                                   class="text-sm font-medium text-indigo-600 transition hover:text-indigo-500">
                                                    {{ __('View proof') }}
                                                </a>
                                            </dd>
                                        </div>
                                    @endif

                                    @if ($payment->verified_at)
                                        <div class="sm:col-span-2">
                                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Checked') }}</dt>
                                            <dd class="mt-0.5 text-sm text-slate-900">
                                                {{ $payment->verified_at->timezone($tz)->format('d M Y, H:i') }}
                                                <span class="text-slate-500">&middot; {{ $payment->verifier?->name ?? __('Unknown') }}</span>
                                                @if ($payment->admin_note)
                                                    <span class="text-slate-500">&middot; {{ $payment->admin_note }}</span>
                                                @endif
                                            </dd>
                                        </div>
                                    @endif
                                </dl>

                                @can(App\Models\Permission::WITHDRAWALS_REVIEW)
                                    @if ($payment->status === App\Enums\ChargePaymentStatus::Pending)
                                        <form method="POST" action="{{ route('withdrawals.charges.verify', [$withdrawal, $payment]) }}"
                                              class="mt-4 flex flex-wrap items-end gap-2 border-t border-slate-100 pt-4">
                                            @csrf

                                            <div class="min-w-48 flex-1">
                                                <x-input-label :for="'charge_note_'.$payment->id" :value="__('Note (optional)')" />
                                                <x-text-input :id="'charge_note_'.$payment->id" name="admin_note" type="text"
                                                              class="mt-1 block w-full" />
                                            </div>

                                            <button type="submit" name="decision" value="verify"
                                                    class="rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-500">
                                                {{ __('Received') }}
                                            </button>

                                            <button type="submit" name="decision" value="reject"
                                                    class="rounded-lg border border-rose-300 bg-white px-3 py-2 text-sm font-semibold text-rose-700 shadow-sm transition hover:bg-rose-50">
                                                {{ __('Not received') }}
                                            </button>
                                        </form>
                                    @endif
                                @endcan
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @can(App\Models\Permission::WITHDRAWALS_REVIEW)
                @if ($withdrawal->status === App\Enums\WithdrawalStatus::Pending)
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h2 class="text-base font-semibold text-slate-900">{{ __('Approve this payout') }}</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ __('The money stays on hold. It only leaves the wallet once you record the transfer.') }}
                        </p>

                        <form method="POST" action="{{ route('withdrawals.approve', $withdrawal) }}" class="mt-5">
                            @csrf
                            <x-primary-button>{{ __('Approve') }}</x-primary-button>
                        </form>

                        <form method="POST" action="{{ route('withdrawals.reject', $withdrawal) }}"
                              class="mt-6 space-y-4 border-t border-slate-100 pt-6">
                            @csrf

                            <div class="mb-2">
                                <x-input-label for="reject_note" :value="__('Reason for rejecting')" />
                                <x-text-input id="reject_note" name="admin_note" type="text" class="mt-1 block w-full"
                                              placeholder="{{ __('e.g. UPI ID does not match the account holder') }}" />
                                <x-input-error :messages="$errors->get('admin_note')" class="mt-2" />
                            </div>

                            <x-danger-button>{{ __('Reject and release funds') }}</x-danger-button>
                        </form>
                    </div>
                @elseif ($withdrawal->status === App\Enums\WithdrawalStatus::Approved)
                    <div class="rounded-2xl border border-indigo-200 bg-white p-6 shadow-sm">
                        <h2 class="text-base font-semibold text-slate-900">{{ __('Record the transfer') }}</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ __('Send :amount to :upi by UPI first, then record it here to take it out of the wallet.', [
                                'amount' => $withdrawal->amount(),
                                'upi' => $withdrawal->upi_id,
                            ]) }}
                        </p>

                        <form method="POST" action="{{ route('withdrawals.pay', $withdrawal) }}" class="mt-5 space-y-4">
                            @csrf

                            <div>
                                <x-input-label for="payment_reference" :value="__('UPI / UTR reference (optional)')" />
                                <x-text-input id="payment_reference" name="payment_reference" type="text"
                                              class="mt-1 block w-full sm:w-96" :value="old('payment_reference')" />
                                <x-input-error :messages="$errors->get('payment_reference')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="pay_note" :value="__('Note (optional)')" />
                                <x-text-input id="pay_note" name="admin_note" type="text" class="mt-1 block w-full"
                                              :value="old('admin_note')" />
                                <x-input-error :messages="$errors->get('admin_note')" class="mt-2" />
                            </div>

                            <button type="submit"
                                    class="inline-flex mt-2 items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-500">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                                {{ __('Mark as paid') }}
                            </button>
                        </form>

                        <form method="POST" action="{{ route('withdrawals.reject', $withdrawal) }}"
                              class="mt-6 space-y-4 border-t border-slate-100 pt-6">
                            @csrf

                            <div>
                                <x-input-label for="reject_note" :value="__('Reason for cancelling')" />
                                <x-text-input id="reject_note" name="admin_note" type="text" class="mt-1 block w-full"
                                              list="withdrawal-reject-suggestions"
                                              placeholder="{{ __('e.g. Transfer failed, UPI ID rejected') }}" />
                                <datalist id="withdrawal-reject-suggestions">
                                    @foreach($recentRejectReasons ?? [] as $item)
                                        <option value="{{ $item }}">{{ $item }}</option>
                                    @endforeach
                                </datalist>
                                @if(!empty($recentRejectReasons) && $recentRejectReasons->isNotEmpty())
                                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                        <span class="text-xs font-medium text-slate-400 mr-0.5">{{ __('Recent choices:') }}</span>
                                        @foreach($recentRejectReasons as $item)
                                            <button type="button"
                                                    onclick="const el = document.getElementById('reject_note'); el.value = @js($item); el.dispatchEvent(new Event('input'));"
                                                    class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-700 transition hover:border-red-300 hover:bg-red-50 hover:text-red-700 active:scale-95 cursor-pointer">
                                                {{ $item }}
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                                <p class="mt-1 mb-2 text-xs text-slate-500">
                                    {{ __('Only do this if the money has not actually been sent.') }}
                                </p>
                                <x-input-error :messages="$errors->get('admin_note')" class="mt-2" />
                            </div>

                            <x-danger-button>{{ __('Cancel and release funds') }}</x-danger-button>
                        </form>
                    </div>
                @endif
            @endcan
        </div>

        <x-wallet-summary :user="$withdrawal->user" :wallet="$wallet" />
    </div>
</x-app-layout>
