<x-app-layout>
    <x-slot name="title">{{ __('Attendance') }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">{{ __('Attendance') }}</h1>
            <p class="text-xs text-slate-500">
                {{ __('Every employee for :date.', ['date' => $day->format('l, d M Y')]) }}
                @if ($isToday)
                    <span class="font-semibold text-indigo-600">{{ __('Today') }}</span>
                @endif
            </p>
        </div>
    </x-slot>

    <x-slot name="actions">
        <div class="flex items-center gap-2">
            <a href="{{ route('attendance.index', array_filter(['date' => $previousDate, 'status' => $status, 'search' => $search])) }}"
               class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">
                &larr; {{ __('Previous day') }}
            </a>

            @if ($nextDate)
                <a href="{{ route('attendance.index', array_filter(['date' => $nextDate, 'status' => $status, 'search' => $search])) }}"
                   class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">
                    {{ __('Next day') }} &rarr;
                </a>
            @endif

            @unless ($isToday)
                <a href="{{ route('attendance.index') }}"
                   class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                    {{ __('Today') }}
                </a>
            @endunless
        </div>
    </x-slot>

    @php($tz = App\Models\EmployeeAttendance::timezone())

    <!-- Totals for the day. Each one is a link that filters the table below. -->
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ([
            ['', __('Employees'), $totals['all'], 'text-slate-900'],
            ['present', __('Checked in'), $totals['present'], 'text-emerald-700'],
            ['checked_out', __('Checked out'), $totals['checkedOut'], 'text-indigo-700'],
            ['not_checked_out', $isToday ? __('Still checked in') : __('Did not check out'), $totals['notCheckedOut'], 'text-amber-700'],
            ['absent', __('No check-in'), $totals['absent'], 'text-rose-700'],
        ] as [$key, $label, $count, $colour])
            <a href="{{ route('attendance.index', array_filter(['date' => $isToday ? null : $date, 'status' => $key, 'search' => $search])) }}"
               @class([
                   'rounded-2xl border bg-white p-5 shadow-sm transition hover:border-indigo-300',
                   'border-indigo-400 ring-1 ring-indigo-200' => $status === $key,
                   'border-slate-200' => $status !== $key,
               ])>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</p>
                <p class="mt-2 text-2xl font-semibold {{ $colour }}">{{ $count }}</p>
            </a>
        @endforeach
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-4">
            <form method="GET" action="{{ route('attendance.index') }}"
                  class="flex flex-col gap-3 lg:flex-row lg:items-center">
                <input type="date" name="date" value="{{ $date }}" max="{{ $today }}"
                       class="rounded-lg border-slate-300 text-sm text-slate-700 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30">

                <div class="relative flex-1">
                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-slate-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </span>

                    <x-text-input name="search" type="search" class="w-full pl-10" :value="$search"
                                  placeholder="{{ __('Search by name, email or mobile') }}" />
                </div>

                <select name="status"
                        class="rounded-lg border-slate-300 text-sm text-slate-700 shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 lg:w-48">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>

                <div class="flex items-center gap-2">
                    <x-primary-button>{{ __('Show') }}</x-primary-button>

                    @if ($search !== '' || $status !== '' || ! $isToday)
                        <a href="{{ route('attendance.index') }}"
                           class="text-sm font-medium text-slate-500 transition hover:text-slate-800">
                            {{ __('Reset') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Employee') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Status') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Check in') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Check out') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Worked') }}</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Actions') }}</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($employees as $employee)
                        @php($attendance = $employee->attendances->first())

                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-6 py-4">
                                <p class="text-sm font-semibold text-slate-900">{{ $employee->name }}</p>
                                <p class="text-sm text-slate-500">{{ $employee->email }}</p>
                            </td>

                            <td class="px-6 py-4">
                                @if ($attendance === null)
                                    <span class="inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-xs font-medium text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                        {{ __('No check-in') }}
                                    </span>
                                @elseif ($attendance->isCheckedOut())
                                    <span class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                                        {{ __('Checked out') }}
                                    </span>
                                @elseif ($isToday)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        {{ __('Checked in') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                        {{ __('Did not check out') }}
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                {{ $attendance?->check_in_at->timezone($tz)->format('H:i') ?? '—' }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                {{ $attendance?->check_out_at?->timezone($tz)->format('H:i') ?? '—' }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                @if (($minutes = $attendance?->workedMinutes()) !== null)
                                    {{ intdiv($minutes, 60) }}h {{ $minutes % 60 }}m
                                @else
                                    —
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                <a href="{{ route('employees.show', $employee) }}"
                                   class="rounded-md px-2.5 py-1.5 font-medium text-indigo-600 transition hover:bg-indigo-50">
                                    {{ __('History') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center">
                                <p class="text-sm font-medium text-slate-900">{{ __('No employees here') }}</p>
                                <p class="mt-1 text-sm text-slate-500">
                                    {{ ($search !== '' || $status !== '') ? __('Try a different status or search.') : __('Give a user the Employee role from the Users page to add them here.') }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($employees->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $employees->links() }}
            </div>
        @endif
    </div>

    <p class="mt-4 text-xs text-slate-500">{{ __('Times shown in :tz.', ['tz' => $tz]) }}</p>
</x-app-layout>
