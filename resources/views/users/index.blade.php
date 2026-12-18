<x-app-layout>
    <x-slot name="title">{{ __('Users') }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">{{ __('Users') }}</h1>
            <p class="text-xs text-slate-500">{{ trans_choice(':count account|:count accounts', $totals['all'], ['count' => $totals['all']]) }}</p>
        </div>
    </x-slot>

    <x-slot name="actions">
        @can('create', App\Models\User::class)
            <a href="{{ route('users.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                {{ __('Add user') }}
            </a>
        @endcan
    </x-slot>

    @cannot('create', App\Models\User::class)
        <div class="mb-6 flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
            </svg>
            <p class="text-sm text-slate-600">
                {{ __('You have read-only access to the user directory. Ask an administrator to make changes.') }}
            </p>
        </div>
    @endcannot

    <!-- Filters -->
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-4">
            <form method="GET" action="{{ route('users.index') }}"
                  class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1">
                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-slate-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </span>

                    <x-text-input name="search" type="search" class="pl-10" :value="$search"
                                  placeholder="{{ __('Search by name, email or mobile') }}" />
                </div>

                <select name="role"
                        class="rounded-lg border-slate-300 text-sm text-slate-700 shadow-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 sm:w-48">
                    <option value="">{{ __('All roles') }}</option>
                    @foreach ($roles as $option)
                        <option value="{{ $option->name }}" @selected($role === $option->name)>{{ $option->label }}</option>
                    @endforeach
                </select>

                <div class="flex items-center gap-2">
                    <x-primary-button>{{ __('Filter') }}</x-primary-button>

                    @if ($search !== '' || $role !== '')
                        <a href="{{ route('users.index') }}"
                           class="rounded-lg px-3 py-2 text-sm font-medium text-slate-500 transition hover:text-slate-800">
                            {{ __('Reset') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('User') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Mobile') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Roles') }}</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Joined') }}</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Actions') }}</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $row)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-slate-800 text-xs font-semibold text-white">
                                        {{ $row->initials() }}
                                    </span>

                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-900">
                                            {{ $row->name }}
                                            @if ($row->is(auth()->user()))
                                                <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-500">{{ __('you') }}</span>
                                            @endif
                                        </p>
                                        <p class="truncate text-sm text-slate-500">{{ $row->email }}</p>
                                    </div>
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">{{ $row->mobile_number }}</td>

                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($row->roles as $assigned)
                                        <x-role-badge :role="$assigned" />
                                    @empty
                                        <span class="text-xs text-slate-400">{{ __('None') }}</span>
                                    @endforelse
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">{{ $row->created_at->timezone($tz)->format('d M Y') }}</td>

                            <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                <div class="flex items-center justify-end gap-1">
                                    @can(App\Models\Permission::WALLET_VIEW)
                                        <a href="{{ route('wallets.show', $row) }}"
                                           class="rounded-md px-2.5 py-1.5 font-medium text-slate-600 transition hover:bg-slate-100">
                                            {{ __('Wallet') }}
                                        </a>
                                    @endcan

                                    @can('update', $row)
                                        <a href="{{ route('users.edit', $row) }}"
                                           class="rounded-md px-2.5 py-1.5 font-medium text-indigo-600 transition hover:bg-indigo-50">
                                            {{ __('Edit') }}
                                        </a>
                                    @endcan

                                    @can('delete', $row)
                                        <form method="POST" action="{{ route('users.destroy', $row) }}"
                                              onsubmit="return confirm('{{ __('Delete :name? This cannot be undone.', ['name' => $row->name]) }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-md px-2.5 py-1.5 font-medium text-rose-600 transition hover:bg-rose-50">
                                                {{ __('Delete') }}
                                            </button>
                                        </form>
                                    @endcan

                                    @cannot('update', $row)
                                        @cannot('delete', $row)
                                            <span class="px-2.5 py-1.5 text-slate-400">&mdash;</span>
                                        @endcannot
                                    @endcannot
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center">
                                <svg class="mx-auto h-10 w-10 text-slate-300" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                                </svg>
                                <p class="mt-3 text-sm font-medium text-slate-900">{{ __('No users found') }}</p>
                                <p class="mt-1 text-sm text-slate-500">
                                    {{ ($search !== '' || $role !== '') ? __('Try a different search or filter.') : __('Add your first user to get started.') }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
