<x-app-layout>
    <x-slot name="title">{{ __('New withdrawal charge') }}</x-slot>

    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('withdrawal-charges.index') }}" class="font-medium text-slate-500 transition hover:text-slate-800">
                {{ __('Withdrawal charges') }}
            </a>
            <span class="text-slate-300">/</span>
            <span class="font-semibold text-slate-900">{{ __('New charge') }}</span>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <form method="POST" action="{{ route('withdrawal-charges.store') }}" enctype="multipart/form-data">
                @include('withdrawal-charges._form', ['submitLabel' => __('Add charge')])
            </form>
        </div>
    </div>
</x-app-layout>
