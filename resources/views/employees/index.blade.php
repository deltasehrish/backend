<x-app-layout>
    <x-slot name="title">{{ __('Employees') }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">{{ __('Employees') }}</h1>
            <p class="text-xs text-slate-500">
                {{ __('Attendance for :date and performance warnings.', ['date' => Illuminate\Support\Carbon::parse($today)->format('d M Y')]) }}
            </p>
        </div>
    </x-slot>

    @php($tz = App\Models\EmployeeAttendance::timezone())

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Employees') }}</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $totals['all'] }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Checked in today') }}</p>
            <p class="mt-2 text-2xl font-semibold text-emerald-700">{{ $totals['present'] }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Checked out today') }}</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $totals['checkedOut'] }}</p>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-4">
            <form method="GET" action="{{ route('employees.index') }}"
                  class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1">
                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-slate-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </span>

                    <x-text-input name="search" type="search" class="w-full pl-10" :value="$search"
                                  placeholder="{{ __('Search by name, email or mobile') }}" />
                </div>

                <div class="flex items-center gap-2">
                    <x-primary-button>{{ __('Search') }}</x-primary-button>

                    @if ($search !== '')
                        <a href="{{ route('employees.index') }}"
                           class="text-sm font-medium text-slate-500 transition hover:text-slate-800">
                            {{ __('Clear') }}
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
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Today') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Check in') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Check out') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Warnings') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Incentives') }}</th>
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
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/20">
                                        {{ __('Not checked in') }}
                                    </span>
                                @elseif ($attendance->isCheckedOut())
                                    <span class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                                        {{ __('Checked out') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        {{ __('Checked in') }}
                                    </span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                {{ $attendance?->check_in_at->timezone($tz)->format('H:i') ?? '—' }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                {{ $attendance?->check_out_at?->timezone($tz)->format('H:i') ?? '—' }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm">
                                <span @class([
                                    'font-semibold',
                                    'text-slate-400' => $employee->performance_warnings_count === 0,
                                    'text-rose-700' => $employee->performance_warnings_count > 0,
                                ])>
                                    {{ $employee->performance_warnings_count }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm">
                                <span @class([
                                    'font-semibold',
                                    'text-slate-400' => $employee->incentives_count === 0,
                                    'text-emerald-700' => $employee->incentives_count > 0,
                                ])>
                                    {{ $employee->incentives_count }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                <a href="{{ route('employees.show', $employee) }}"
                                   class="rounded-md px-2.5 py-1.5 font-medium text-indigo-600 transition hover:bg-indigo-50">
                                    {{ __('View') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-16 text-center">
                                <p class="text-sm font-medium text-slate-900">{{ __('No employees here') }}</p>
                                <p class="mt-1 text-sm text-slate-500">
                                    {{ $search !== '' ? __('Try a different search.') : __('Give a user the Employee role from the Users page to add them here.') }}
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
</x-app-layout>
