@props(['user', 'wallet'])

{{-- The customer card shown beside every request under review. --}}
<div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <div class="flex items-center gap-3">
        <span class="grid h-11 w-11 shrink-0 p-3 place-items-center rounded-full bg-slate-800 text-sm font-semibold text-white">
            {{ $user->initials() }}
        </span>

        <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
            <p class="truncate text-sm text-slate-500">{{ $user->email }}</p>
        </div>
    </div>

    <dl class="mt-5 space-y-3 border-t border-slate-100 pt-4 text-sm">
        <div class="flex items-center justify-between gap-3">
            <dt class="text-slate-500">{{ __('Mobile') }}</dt>
            <dd class="font-medium text-slate-900">{{ $user->mobile_number }}</dd>
        </div>

        <div class="flex items-center justify-between gap-3">
            <dt class="text-slate-500">{{ __('Wallet balance') }}</dt>
            <dd class="font-semibold text-slate-900"><x-money :paise="$wallet->balance_paise" /></dd>
        </div>

        <div class="flex items-center justify-between gap-3">
            <dt class="text-slate-500">{{ __('On hold') }}</dt>
            <dd class="font-medium text-amber-700"><x-money :paise="$wallet->locked_paise" /></dd>
        </div>

        <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-3">
            <dt class="text-slate-500">{{ __('Available') }}</dt>
            <dd class="font-semibold text-emerald-700"><x-money :paise="$wallet->availablePaise()" /></dd>
        </div>
    </dl>

    @can(App\Models\Permission::WALLET_VIEW)
        <a href="{{ route('wallets.show', $user) }}"
           class="mt-4 flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            {{ __('Open full wallet') }}
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
            </svg>
        </a>
    @endcan
</div>
