@props([
    'action',
    'statuses',
    'status',
    'search',
    'placeholder' => 'Search',
])

{{-- The filter bar shared by the deposit, trading and withdrawal queues. --}}
<form method="GET" action="{{ $action }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
    <div class="relative flex-1">
        <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-slate-400">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
            </svg>
        </span>

        <x-text-input name="search" type="search" class="pl-10" :value="$search" :placeholder="$placeholder" />
    </div>

    <select name="status"
            class="rounded-lg border-slate-300 text-sm text-slate-700 shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 sm:w-56">
        <option value="all">{{ __('All statuses') }}</option>
        @foreach ($statuses as $case)
            <option value="{{ $case->value }}" @selected($status === $case->value)>{{ $case->label() }}</option>
        @endforeach
    </select>

    <div class="flex items-center gap-2">
        <x-primary-button>{{ __('Filter') }}</x-primary-button>

        @if ($search !== '' || $status !== 'all')
            <a href="{{ $action }}?status=all"
               class="rounded-lg px-3 py-2 text-sm font-medium text-slate-500 transition hover:text-slate-800">
                {{ __('Reset') }}
            </a>
        @endif
    </div>
</form>
