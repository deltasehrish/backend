<x-app-layout>
    <x-slot name="title">{{ $employee->name }}</x-slot>

    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('employees.index') }}" class="font-medium text-slate-500 transition hover:text-slate-800">
                {{ __('Employees') }}
            </a>
            <span class="text-slate-300">/</span>
            <span class="font-semibold text-slate-900">{{ $employee->name }}</span>
        </div>
    </x-slot>

    @php($tz = App\Models\EmployeeAttendance::timezone())

    <div class="grid gap-6 lg:grid-cols-3">
        <!-- Performance warnings -->
        <div class="space-y-6 lg:col-span-1">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-base font-semibold text-slate-900">{{ $employee->name }}</p>
                <p class="text-sm text-slate-500">{{ $employee->email }}</p>
                @if ($employee->mobile_number)
                    <p class="text-sm text-slate-500">{{ $employee->mobile_number }}</p>
                @endif
            </div>

            <!-- Incentives: a count only -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">{{ __('Incentives') }}</h2>
                    <span @class([
                        'rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset',
                        'bg-slate-100 text-slate-600 ring-slate-500/20' => $incentiveCount === 0,
                        'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $incentiveCount > 0,
                    ])>
                        {{ $incentiveCount }}
                    </span>
                </div>

                <p class="mt-4 text-sm text-slate-500">
                    {{ trans_choice('{0} No incentives given.|{1} 1 incentive given.|[2,*] :count incentives given.', $incentiveCount) }}
                </p>

                @can(App\Models\Permission::EMPLOYEES_INCENTIVES_MANAGE)
                    <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6">
                        <form method="POST" action="{{ route('employees.incentives.store', $employee) }}">
                            @csrf
                            <x-primary-button>{{ __('Add incentive') }}</x-primary-button>
                        </form>

                        @if ($incentiveCount > 0)
                            <form method="POST" action="{{ route('employees.incentives.destroy', $employee) }}"
                                  onsubmit="return confirm('{{ __('Take one incentive off?') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm font-semibold text-slate-500 transition hover:text-rose-700">
                                    {{ __('Remove one') }}
                                </button>
                            </form>
                        @endif
                    </div>
                @endcan
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">{{ __('Performance warnings') }}</h2>
                    <span @class([
                        'rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset',
                        'bg-slate-100 text-slate-600 ring-slate-500/20' => $warnings->isEmpty(),
                        'bg-rose-50 text-rose-700 ring-rose-600/20' => $warnings->isNotEmpty(),
                    ])>
                        {{ $warnings->count() }}
                    </span>
                </div>

                @if ($warnings->isEmpty())
                    <p class="mt-4 text-sm text-slate-500">{{ __('No warnings issued.') }}</p>
                @else
                    <ol class="mt-4 space-y-3">
                        @foreach ($warnings as $warning)
                            <li class="rounded-xl border border-rose-200 bg-rose-50/50 p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <p class="text-xs font-bold uppercase tracking-wider text-rose-700">
                                        {{ __('Performance warning :n', ['n' => $loop->iteration]) }}
                                    </p>

                                    @can(App\Models\Permission::EMPLOYEES_WARNINGS_MANAGE)
                                        <form method="POST" action="{{ route('employees.warnings.destroy', [$employee, $warning]) }}"
                                              onsubmit="return confirm('{{ __('Remove this warning?') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-slate-500 transition hover:text-rose-700">
                                                {{ __('Remove') }}
                                            </button>
                                        </form>
                                    @endcan
                                </div>

                                <p class="mt-2 whitespace-pre-line text-sm text-slate-800">{{ $warning->reason }}</p>

                                <p class="mt-2 text-xs text-slate-500">
                                    {{ $warning->created_at->timezone($tz)->format('d M Y, H:i') }}
                                    @if ($warning->issuer)
                                        · {{ __('by :name', ['name' => $warning->issuer->name]) }}
                                    @endif
                                </p>
                            </li>
                        @endforeach
                    </ol>
                @endif

                @can(App\Models\Permission::EMPLOYEES_WARNINGS_MANAGE)
                    <div class="mt-6 border-t border-slate-100 pt-6">
                        <form method="POST" action="{{ route('employees.warnings.store', $employee) }}">
                            @csrf

                            <x-input-label for="reason" :value="__('Issue warning :n', ['n' => $warnings->count() + 1])" />
                            <textarea id="reason" name="reason" rows="4" required maxlength="1000"
                                      class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30"
                                      placeholder="{{ __('What the warning is for. The employee sees this in the app.') }}">{{ old('reason') }}</textarea>
                            <x-input-error :messages="$errors->get('reason')" class="mt-2" />

                            <div class="mt-4">
                                <x-danger-button>{{ __('Issue warning') }}</x-danger-button>
                            </div>
                        </form>
                    </div>
                @endcan
            </div>
        </div>

        <!-- Attendance -->
        <div class="lg:col-span-2">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h2 class="text-base font-semibold text-slate-900">{{ __('Attendance') }}</h2>
                    <p class="text-xs text-slate-500">{{ __('Times shown in :tz.', ['tz' => $tz]) }}</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Date') }}</th>
                                <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Check in') }}</th>
                                <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Check out') }}</th>
                                <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Worked') }}</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @forelse ($attendances as $attendance)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-slate-900">
                                        {{ $attendance->workDate()->format('D, d M Y') }}
                                        @if ($attendance->work_date === $today)
                                            <span class="ml-1 text-xs font-semibold text-indigo-600">{{ __('Today') }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                        {{ $attendance->check_in_at->timezone($tz)->format('H:i') }}
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                        @if ($attendance->isCheckedOut())
                                            {{ $attendance->check_out_at->timezone($tz)->format('H:i') }}
                                        @elseif ($attendance->work_date === $today)
                                            <span class="text-emerald-700">{{ __('Still checked in') }}</span>
                                        @else
                                            <span class="text-amber-700">{{ __('Did not check out') }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                        @if (($minutes = $attendance->workedMinutes()) !== null)
                                            {{ intdiv($minutes, 60) }}h {{ $minutes % 60 }}m
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-16 text-center">
                                        <p class="text-sm font-medium text-slate-900">{{ __('No attendance yet') }}</p>
                                        <p class="mt-1 text-sm text-slate-500">{{ __('Days appear here once the employee checks in from the app.') }}</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($attendances->hasPages())
                    <div class="border-t border-slate-200 px-4 py-3">
                        {{ $attendances->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
