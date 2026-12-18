<x-app-layout>
    <x-slot name="title">{{ __('Edit user') }}</x-slot>

    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('users.index') }}" class="font-medium text-slate-500 transition hover:text-slate-800">{{ __('Users') }}</a>
            <span class="text-slate-300">/</span>
            <span class="truncate font-semibold text-slate-900">{{ $user->name }}</span>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl">
        <div class="mb-6 flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-slate-800 text-sm font-semibold text-white">
                {{ $user->initials() }}
            </span>

            <div class="min-w-0">
                <p class="truncate text-base font-semibold text-slate-900">{{ $user->name }}</p>
                <p class="truncate text-sm text-slate-500">
                    {{ __('Joined :date', ['date' => $user->created_at->timezone($tz)->format('d M Y')]) }}
                </p>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <form method="POST" action="{{ route('users.update', $user) }}">
                @method('PUT')
                @include('users._form', ['submitLabel' => __('Save changes')])
            </form>
        </div>
    </div>
</x-app-layout>
