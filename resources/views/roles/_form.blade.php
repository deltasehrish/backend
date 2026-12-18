@csrf

<div class="space-y-8">
    <section>
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">{{ __('Role') }}</h2>

        <div class="mt-4 space-y-5">
            <div>
                <x-input-label for="label" :value="__('Name')" />
                <x-text-input id="label" name="label" type="text" class="mt-1.5"
                              :value="old('label', $role->label)" required autofocus
                              :disabled="$role->exists && $role->isAdminRole()"
                              placeholder="{{ __('e.g. Support Agent') }}" />

                @if ($role->exists && $role->isAdminRole())
                    <input type="hidden" name="label" value="{{ $role->label }}">
                    <p class="mt-1.5 text-sm text-slate-500">{{ __('The built-in Administrator role cannot be renamed.') }}</p>
                @endif

                <x-input-error class="mt-2" :messages="$errors->get('label')" />
            </div>

            <div>
                <x-input-label for="description" :value="__('Description')" />
                <x-text-input id="description" name="description" type="text" class="mt-1.5"
                              :value="old('description', $role->description)"
                              placeholder="{{ __('What this role is for') }}" />
                <x-input-error class="mt-2" :messages="$errors->get('description')" />
            </div>
        </div>
    </section>

    <section class="border-t border-slate-200 pt-8">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">{{ __('Permissions') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('Tick everything this role is allowed to do.') }}</p>
            </div>

            <label class="flex shrink-0 cursor-pointer items-center gap-2 text-sm text-slate-600">
                <input type="checkbox"
                       onclick="this.closest('form').querySelectorAll('input[name=\'permissions[]\']').forEach(cb => cb.checked = this.checked)"
                       class="h-4 w-4 rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500/30">
                {{ __('Select all') }}
            </label>
        </div>

        <div class="mt-5 space-y-6">
            @foreach ($groupedPermissions as $group => $permissions)
                <div class="rounded-xl border border-slate-200">
                    <p class="border-b border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        {{ $group }}
                    </p>

                    <div class="divide-y divide-slate-100">
                        @foreach ($permissions as $permission)
                            @php
                                $checked = in_array($permission->id, old('permissions', $selectedPermissions), false);
                            @endphp

                            <label class="flex cursor-pointer items-start gap-3 px-4 py-3 transition hover:bg-slate-50">
                                <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked($checked)
                                       class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500/30">

                                <span class="min-w-0">
                                    <span class="block text-sm font-medium text-slate-900">{{ $permission->label }}</span>
                                    <span class="mt-0.5 block text-sm text-slate-500">{{ $permission->description }}</span>
                                </span>

                                <code class="ml-auto hidden shrink-0 rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-500 sm:block">{{ $permission->name }}</code>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <x-input-error class="mt-3" :messages="$errors->get('permissions')" />
    </section>
</div>

<div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-200 pt-6">
    <a href="{{ route('roles.index') }}"
       class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">
        {{ __('Cancel') }}
    </a>

    <x-primary-button>{{ $submitLabel }}</x-primary-button>
</div>
