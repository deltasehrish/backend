<x-app-layout>
    <x-slot name="title">{{ __('AI Trading') }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">{{ __('AI Trading') }}</h1>
            <p class="text-xs text-slate-500">
                {{ __(':pending waiting to start · :running in progress', ['pending' => $pendingCount, 'running' => $runningCount]) }}
            </p>
        </div>
    </x-slot>

    @cannot(App\Models\Permission::TRADING_MANAGE)
        <div class="mb-6 flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
            </svg>
            <p class="text-sm text-slate-600">
                {{ __('You can watch the trading queue but not start or settle runs.') }}
            </p>
        </div>
    @endcannot

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-4">
            <x-queue-filters :action="route('trading.index')"
                             :statuses="App\Enums\TradingStatus::cases()"
                             :status="$status"
                             :search="$search"
                             :placeholder="__('Search by customer name, email or mobile')" />
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Customer') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('In play') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Result') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Requested') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Status') }}</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Actions') }}</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($trades as $trade)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-6 py-4">
                                <p class="text-sm font-semibold text-slate-900">{{ $trade->user->name }}</p>
                                <p class="text-sm text-slate-500">{{ $trade->user->email }}</p>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm font-semibold text-slate-900">
                                <x-money :paise="$trade->amount_paise" />
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm">
                                @if ($trade->profit_paise === null)
                                    <span class="text-slate-400">&mdash;</span>
                                @else
                                    <x-money :paise="$trade->profit_paise" signed class="font-semibold" />
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                {{ $trade->created_at->timezone($tz)->format('d M Y, H:i') }}
                            </td>

                            <td class="px-6 py-4"><x-status-badge :status="$trade->status" /></td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                <a href="{{ route('trading.show', $trade) }}"
                                   class="rounded-md px-2.5 py-1.5 font-medium text-indigo-600 transition hover:bg-indigo-50">
                                    {{ $trade->status->isOpen() ? __('Manage') : __('View') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <svg class="mx-auto h-10 w-10 text-slate-300" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" />
                                </svg>
                                <p class="mt-3 text-sm font-medium text-slate-900">{{ __('No trading requests here') }}</p>
                                <p class="mt-1 text-sm text-slate-500">{{ __('Try a different status or search.') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($trades->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $trades->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
