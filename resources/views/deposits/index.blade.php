<x-app-layout>
    <x-slot name="title">{{ __('Deposits') }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">{{ __('Deposits') }}</h1>
            <p class="text-xs text-slate-500">
                {{ trans_choice(':count payment awaiting verification|:count payments awaiting verification', $pendingCount, ['count' => $pendingCount]) }}
            </p>
        </div>
    </x-slot>

    @cannot(App\Models\Permission::DEPOSITS_REVIEW)
        <div class="mb-6 flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
            </svg>
            <p class="text-sm text-slate-600">
                {{ __('You can review the queue but not approve payments. Ask an administrator to credit a wallet.') }}
            </p>
        </div>
    @endcannot

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-4">
            <x-queue-filters :action="route('deposits.index')"
                             :statuses="App\Enums\DepositStatus::cases()"
                             :status="$status"
                             :search="$search"
                             :placeholder="__('Search by reference, name, email or mobile')" />
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Customer') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Claimed') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Reference') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Submitted') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Status') }}</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Actions') }}</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($deposits as $deposit)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-6 py-4">
                                <p class="text-sm font-semibold text-slate-900">{{ $deposit->user->name }}</p>
                                <p class="text-sm text-slate-500">{{ $deposit->user->email }}</p>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm font-semibold text-slate-900">
                                <x-money :paise="$deposit->amount_paise" />

                                @if ($deposit->credited_paise !== null && $deposit->credited_paise !== $deposit->amount_paise)
                                    <span class="block text-xs font-normal text-slate-500">
                                        {{ __('credited') }} <x-money :paise="$deposit->credited_paise" />
                                    </span>
                                @endif
                            </td>

                            <td class="px-6 py-4 font-mono text-xs text-slate-600">{{ $deposit->reference ?: '—' }}</td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                {{ $deposit->created_at->timezone($tz)->format('d M Y, H:i') }}
                            </td>

                            <td class="px-6 py-4"><x-status-badge :status="$deposit->status" /></td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                <a href="{{ route('deposits.show', $deposit) }}"
                                   class="rounded-md px-2.5 py-1.5 font-medium text-indigo-600 transition hover:bg-indigo-50">
                                    {{ $deposit->status->isPending() ? __('Review') : __('View') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <svg class="mx-auto h-10 w-10 text-slate-300" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                                </svg>
                                <p class="mt-3 text-sm font-medium text-slate-900">{{ __('No deposits here') }}</p>
                                <p class="mt-1 text-sm text-slate-500">{{ __('Try a different status or search.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($deposits->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $deposits->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
