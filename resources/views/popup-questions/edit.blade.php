<x-app-layout>
    <x-slot name="title">{{ __('Edit question') }}</x-slot>

    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('popup-questions.index') }}" class="font-medium text-slate-500 transition hover:text-slate-800">
                {{ __('Questions & answers') }}
            </a>
            <span class="text-slate-300">/</span>
            <span class="truncate font-semibold text-slate-900">{{ $popupQuestion->question }}</span>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <form method="POST" action="{{ route('popup-questions.update', $popupQuestion) }}">
                @method('PUT')
                @include('popup-questions._form', ['submitLabel' => __('Save changes')])
            </form>
        </div>

        <div class="rounded-2xl border border-rose-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">{{ __('Delete this question') }}</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ __('It is removed for good. To take it out of the popup for now, hide it instead.') }}
            </p>

            <form method="POST" action="{{ route('popup-questions.destroy', $popupQuestion) }}" class="mt-5"
                  onsubmit="return confirm('{{ __('Delete this question?') }}');">
                @csrf
                @method('DELETE')
                <x-danger-button>{{ __('Delete question') }}</x-danger-button>
            </form>
        </div>
    </div>
</x-app-layout>
