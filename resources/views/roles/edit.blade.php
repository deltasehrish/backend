<x-app-layout>
    <x-slot name="title">{{ __('Edit role') }}</x-slot>

    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('roles.index') }}" class="font-medium text-slate-500 transition hover:text-slate-800">{{ __('Roles') }}</a>
            <span class="text-slate-300">/</span>
            <span class="truncate font-semibold text-slate-900">{{ $role->label }}</span>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <form method="POST" action="{{ route('roles.update', $role) }}">
                @method('PUT')
                @include('roles._form', ['submitLabel' => __('Save permissions')])
            </form>
        </div>
    </div>
</x-app-layout>
