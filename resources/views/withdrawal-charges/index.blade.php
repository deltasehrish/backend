<x-app-layout>
    <x-slot name="title">{{ __('Withdrawal charges') }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">{{ __('Withdrawal charges') }}</h1>
            <p class="text-xs text-slate-500">
                {{ __('Each charge is one popup the customer pays before their payout is accepted.') }}
            </p>
        </div>
    </x-slot>

    <x-slot name="actions">
        <a href="{{ route('withdrawal-charges.create') }}"
           class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            {{ __('Add charge') }}
        </a>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <!-- The sequence -->
        <div class="space-y-4 lg:col-span-2">
            @if ($charges->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                    <h2 class="text-base font-semibold text-slate-900">{{ __('No charges yet') }}</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                        {{ __('Customers go straight from the withdrawal form to the queue. Add a charge — GST, a platform fee — and they will be walked through a popup for each one first.') }}
                    </p>

                    <a href="{{ route('withdrawal-charges.create') }}"
                       class="mt-6 inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                        {{ __('Add the first charge') }}
                    </a>
                </div>
            @else
                @foreach ($charges as $charge)
                    {{-- Numbered among what every customer sees; a targeted charge's
                         position differs from one customer to the next. --}}
                    @php($step = $charges->where('is_active', true)->where('applies_to_all', true)->values()->search(fn ($c) => $c->is($charge)))

                    <div class="rounded-2xl border bg-white p-5 shadow-sm {{ $charge->is_active ? 'border-slate-200' : 'border-slate-200 bg-slate-50 opacity-75' }}">
                        <div class="flex items-start gap-4">
                            <img src="{{ $charge->qrUrl() }}" alt="{{ $charge->title }}"
                                 class="h-20 w-20 shrink-0 rounded-lg border border-slate-200 object-contain p-1">

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($charge->is_active && $charge->applies_to_all)
                                        <span class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                                            {{ __('Popup :n', ['n' => $step + 1]) }}
                                        </span>
                                    @elseif ($charge->is_active)
                                        <span class="inline-flex items-center rounded-full bg-violet-50 px-2 py-0.5 text-xs font-semibold text-violet-700 ring-1 ring-inset ring-violet-600/20">
                                            {{ __('Selected customers only') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/20">
                                            {{ __('Not collected') }}
                                        </span>
                                    @endif

                                    <h2 class="truncate text-base font-semibold text-slate-900">{{ $charge->title }}</h2>
                                </div>

                                @if ($charge->description)
                                    <p class="mt-0.5 truncate text-sm text-slate-500">{{ $charge->description }}</p>
                                @endif

                                <dl class="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-sm">
                                    <div class="flex items-center gap-2">
                                        <dt class="text-slate-500">{{ __('Charges') }}</dt>
                                        <dd class="font-semibold text-slate-900">{{ $charge->rule() }}</dd>
                                    </div>

                                    @if ($charge->upi_id)
                                        <div class="flex items-center gap-2">
                                            <dt class="text-slate-500">{{ __('UPI') }}</dt>
                                            <dd class="font-mono text-xs text-slate-700">{{ $charge->upi_id }}</dd>
                                        </div>
                                    @endif

                                    <div class="flex items-center gap-2">
                                        <dt class="text-slate-500">{{ __('Order') }}</dt>
                                        <dd class="text-slate-700">{{ $charge->sort_order }}</dd>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <dt class="text-slate-500">{{ __('Who pays') }}</dt>
                                        <dd>
                                            @if ($charge->applies_to_all)
                                                <span class="text-slate-700">{{ __('All customers') }}</span>
                                            @else
                                                <span class="inline-flex items-center rounded-full bg-violet-50 px-2 py-0.5 text-xs font-semibold text-violet-700 ring-1 ring-inset ring-violet-600/20"
                                                      title="{{ $charge->customers->pluck('name')->join(', ') }}">
                                                    {{ trans_choice(':count customer|:count customers', $charge->customers_count) }}
                                                </span>
                                            @endif
                                        </dd>
                                    </div>
                                </dl>

                                @if (! $charge->applies_to_all && $charge->customers->isNotEmpty())
                                    <p class="mt-2 truncate text-xs text-slate-500">
                                        {{ $charge->customers->take(5)->pluck('name')->join(', ') }}@if ($charge->customers_count > 5) {{ __('and :n more', ['n' => $charge->customers_count - 5]) }}@endif
                                    </p>
                                @endif
                            </div>

                            <div class="flex shrink-0 items-center gap-1">
                                <a href="{{ route('withdrawal-charges.edit', $charge) }}"
                                   class="rounded-md px-2 py-1 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-50">
                                    {{ __('Edit') }}
                                </a>

                                <form method="POST" action="{{ route('withdrawal-charges.toggle', $charge) }}">
                                    @csrf
                                    <button type="submit"
                                            class="rounded-md px-2 py-1 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">
                                        {{ $charge->is_active ? __('Stop') : __('Collect') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>

        <!-- What the customer ends up paying -->
        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">{{ __('Worked example') }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('Percentage charges depend on the amount, so try one out. Covers the charges all customers pay; customers with their own charges pay those on top.') }}
                </p>

                <form method="GET" class="mt-4 flex items-end gap-2">
                    <div class="flex-1">
                        <x-input-label for="sample" :value="__('Withdrawal of')" />
                        <x-text-input id="sample" name="sample" type="text" class="mt-1 block w-full"
                                      :value="$sample" />
                    </div>

                    <x-secondary-button type="submit" class="mb-0.5">{{ __('Apply') }}</x-secondary-button>
                </form>

                @if ($quote['step_count'] === 0)
                    <p class="mt-5 rounded-lg bg-slate-50 p-4 text-center text-sm text-slate-500">
                        {{ __('Nothing is collected — customers submit the payout form straight away.') }}
                    </p>
                @else
                    <dl class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-sm">
                        @foreach ($quote['steps'] as $line)
                            <div class="flex items-baseline justify-between gap-3">
                                <dt class="text-slate-600">
                                    {{ $line['title'] }}
                                    <span class="text-xs text-slate-400">{{ $line['rule'] }}</span>
                                </dt>
                                <dd class="shrink-0 font-medium text-slate-900">{{ $line['amount'] }}</dd>
                            </div>
                        @endforeach

                        <div class="flex items-baseline justify-between gap-3 border-t border-slate-200 pt-3">
                            <dt class="font-semibold text-slate-900">{{ __('Total charges') }}</dt>
                            <dd class="text-lg font-bold text-slate-900">
                                <x-money :paise="$quote['total_paise']" />
                            </dd>
                        </div>

                        <div class="flex items-baseline justify-between gap-3">
                            <dt class="text-slate-600">{{ __('Customer still receives') }}</dt>
                            <dd class="font-semibold text-emerald-700"><x-money :paise="$samplePaise" /></dd>
                        </div>
                    </dl>

                    <p class="mt-4 rounded-lg bg-slate-50 p-3 text-xs text-slate-500">
                        {{ __('Charges are paid into their own QR codes, so the payout itself is not reduced.') }}
                    </p>
                @endif
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">{{ __('How it works') }}</h2>
                <ol class="mt-3 space-y-3 text-sm text-slate-600">
                    <li class="flex gap-3">
                        <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-slate-100 text-xs font-semibold text-slate-700">1</span>
                        {{ __('The customer enters the amount they want to withdraw.') }}
                    </li>
                    <li class="flex gap-3">
                        <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-slate-100 text-xs font-semibold text-slate-700">2</span>
                        {{ __('One popup appears per charge, in the order above. They scan its QR, pay, and enter the UTR.') }}
                    </li>
                    <li class="flex gap-3">
                        <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-slate-100 text-xs font-semibold text-slate-700">3</span>
                        {{ __('Only once every charge is paid does the payout form go through to the queue.') }}
                    </li>
                    <li class="flex gap-3">
                        <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-slate-100 text-xs font-semibold text-slate-700">4</span>
                        {{ __('You check each payment off on the withdrawal itself.') }}
                    </li>
                </ol>
            </div>
        </div>
    </div>
</x-app-layout>
