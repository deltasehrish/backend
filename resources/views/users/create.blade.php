<x-app-layout>
    <x-slot name="title">{{ __('Add user') }}</x-slot>

    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('users.index') }}" class="font-medium text-slate-500 transition hover:text-slate-800">{{ __('Users') }}</a>
            <span class="text-slate-300">/</span>
            <span class="font-semibold text-slate-900">{{ __('Add user') }}</span>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <form method="POST" action="{{ route('users.store') }}">
                @include('users._form', ['submitLabel' => __('Create user')])
            </form>
        </div>
    </div>
</x-app-layout>
