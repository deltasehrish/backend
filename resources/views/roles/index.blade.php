<x-app-layout>
    <x-slot name="title">{{ __('Roles & permissions') }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">{{ __('Roles & permissions') }}</h1>
            <p class="text-xs text-slate-500">{{ __('Control what each type of login can do.') }}</p>
        </div>
    </x-slot>

    <x-slot name="actions">
        @can(App\Models\Permission::ROLES_MANAGE)
            <a href="{{ route('roles.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                {{ __('New role') }}
            </a>
        @endcan
    </x-slot>

    <div class="grid gap-4 lg:grid-cols-2">
        @foreach ($roles as $role)
            <div class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-semibold text-slate-900">{{ $role->label }}</h2>

                            @if ($role->isAdminRole())
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-500">{{ __('built-in') }}</span>
                            @endif
                        </div>

                        <p class="mt-1 text-sm text-slate-500">{{ $role->description }}</p>
                    </div>

                    <span class="shrink-0 rounded-lg bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-600">
                        {{ trans_choice(':count user|:count users', $role->users_count, ['count' => $role->users_count]) }}
                    </span>
                </div>

                <div class="mt-5 flex-1">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Permissions') }}</p>
                        <p class="text-xs text-slate-400">{{ $role->permissions->count() }} / {{ $permissionCount }}</p>
                    </div>

                    @if ($role->permissions->isEmpty())
                        <p class="mt-3 text-sm text-slate-400">
                            {{ __('No permissions — this role can only reach the dashboard and its own profile.') }}
                        </p>
                    @else
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach ($role->permissions as $permission)
                                <span class="inline-flex items-center gap-1 rounded-md bg-slate-50 px-2 py-1 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-200">
                                    <svg class="h-3 w-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                    </svg>
                                    {{ $permission->label }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>

                @can(App\Models\Permission::ROLES_MANAGE)
                    <div class="mt-6 flex items-center gap-2 border-t border-slate-100 pt-4">
                        <a href="{{ route('roles.edit', $role) }}"
                           class="rounded-md px-2.5 py-1.5 text-sm font-medium text-indigo-600 transition hover:bg-indigo-50">
                            {{ __('Edit permissions') }}
                        </a>

                        @unless ($role->isAdminRole())
                            <form method="POST" action="{{ route('roles.destroy', $role) }}"
                                  onsubmit="return confirm('{{ __('Delete the :label role?', ['label' => $role->label]) }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="rounded-md px-2.5 py-1.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                                    {{ __('Delete') }}
                                </button>
                            </form>
                        @endunless
                    </div>
                @endcan
            </div>
        @endforeach
    </div>

    @cannot(App\Models\Permission::ROLES_MANAGE)
        <p class="mt-6 text-sm text-slate-500">
            {{ __('You can view roles but not change them. Ask an administrator for the "Manage roles" permission.') }}
        </p>
    @endcannot
</x-app-layout>
