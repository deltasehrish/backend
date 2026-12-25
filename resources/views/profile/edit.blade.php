<x-app-layout>
    <x-slot name="title">{{ __('My Profile') }}</x-slot>

    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">{{ __('My Profile') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <!-- Identity card -->
        <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-slate-800 text-base font-semibold text-white">
                {{ $user->initials() }}
            </span>

            <div class="min-w-0 flex-1">
                <p class="truncate text-base font-semibold text-slate-900">{{ $user->name }}</p>
                <p class="truncate text-sm text-slate-500">{{ $user->email }}</p>
            </div>

            <div class="hidden flex-wrap justify-end gap-1 sm:flex">
                @foreach ($user->roles as $role)
                    <x-role-badge :role="$role" />
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            @include('profile.partials.update-password-form')
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            @include('profile.partials.update-security-question-form')
        </div>

        <div class="rounded-2xl border border-rose-200 bg-white p-6 shadow-sm sm:p-8">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
