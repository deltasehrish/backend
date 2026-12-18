<x-app-layout>
    <x-slot name="title">{{ __('Withdrawals') }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">{{ __('Withdrawals') }}</h1>
            <p class="text-xs text-slate-500">
                {{ __(':pending awaiting approval · :approved approved and unpaid', ['pending' => $pendingCount, 'approved' => $approvedCount]) }}
            </p>
        </div>
    </x-slot>

    @cannot(App\Models\Permission::WITHDRAWALS_REVIEW)
        <div class="mb-6 flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
            </svg>
            <p class="text-sm text-slate-600">
                {{ __('You can see payout requests but not approve or pay them.') }}
            </p>
        </div>
    @endcannot

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-4">
            <x-queue-filters :action="route('withdrawals.index')"
                             :statuses="App\Enums\WithdrawalStatus::cases()"
                             :status="$status"
                             :search="$search"
                             :placeholder="__('Search by UPI ID, name, email or mobile')" />
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Customer') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Amount') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Pay to') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Requested') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Status') }}</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Actions') }}</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($withdrawals as $withdrawal)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-6 py-4">
                                <p class="text-sm font-semibold text-slate-900">{{ $withdrawal->name }}</p>
                                <p class="text-sm text-slate-500">{{ $withdrawal->mobile_number }}</p>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm font-semibold text-slate-900">
                                <x-money :paise="$withdrawal->amount_paise" />
                            </td>

                            <td class="px-6 py-4 font-mono text-xs text-slate-600">{{ $withdrawal->upi_id }}</td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                {{ $withdrawal->created_at->timezone($tz)->format('d M Y, H:i') }}
                            </td>

                            <td class="px-6 py-4"><x-status-badge :status="$withdrawal->status" /></td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                <a href="{{ route('withdrawals.show', $withdrawal) }}"
                                   class="rounded-md px-2.5 py-1.5 font-medium text-indigo-600 transition hover:bg-indigo-50">
                                    {{ $withdrawal->status->isOpen() ? __('Review') : __('View') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <svg class="mx-auto h-10 w-10 text-slate-300" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <p class="mt-3 text-sm font-medium text-slate-900">{{ __('No withdrawals here') }}</p>
                                <p class="mt-1 text-sm text-slate-500">{{ __('Try a different status or search.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($withdrawals->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $withdrawals->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
