<x-app-layout>
    <x-slot name="title">{{ __('Questions & answers') }}</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">{{ __('Questions & answers') }}</h1>
            <p class="text-xs text-slate-500">
                {{ __('Shown to customers in a popup when they open the app, in the order below.') }}
            </p>
        </div>
    </x-slot>

    <x-slot name="actions">
        <a href="{{ route('popup-questions.create') }}"
           class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            {{ __('Add question') }}
        </a>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-4">
        @if ($questions->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                <h2 class="text-base font-semibold text-slate-900">{{ __('No questions yet') }}</h2>
                <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                    {{ __('Add Yes / No questions and mark the correct answer. Customers see them in a popup when they open the app and find out if they were right.') }}
                </p>

                <a href="{{ route('popup-questions.create') }}"
                   class="mt-6 inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                    {{ __('Add the first question') }}
                </a>
            </div>
        @else
            @foreach ($questions as $popupQuestion)
                <div class="rounded-2xl border border-slate-200 p-5 shadow-sm {{ $popupQuestion->is_active ? 'bg-white' : 'bg-slate-50 opacity-75' }}">
                    <div class="flex items-start gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/20">
                                    {{ __('Order :n', ['n' => $popupQuestion->sort_order]) }}
                                </span>

                                @unless ($popupQuestion->is_active)
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                        {{ __('Hidden') }}
                                    </span>
                                @endunless
                            </div>

                            <h2 class="mt-2 text-base font-semibold text-slate-900">{{ $popupQuestion->question }}</h2>
                            <div class="mt-2 flex gap-2">
                                @foreach (App\Models\PopupQuestion::ANSWERS as $answer)
                                    @if ($answer === $popupQuestion->correct_answer)
                                        <span class="inline-flex items-center gap-1 rounded-md border border-emerald-300 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                            </svg>
                                            {{ __($answer) }}
                                            <span class="sr-only">{{ __('(correct)') }}</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-md border border-slate-200 px-2.5 py-0.5 text-xs font-medium text-slate-500">
                                            {{ __($answer) }}
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-1">
                            <a href="{{ route('popup-questions.edit', $popupQuestion) }}"
                               class="rounded-md px-2 py-1 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-50">
                                {{ __('Edit') }}
                            </a>

                            <form method="POST" action="{{ route('popup-questions.toggle', $popupQuestion) }}">
                                @csrf
                                <button type="submit"
                                        class="rounded-md px-2 py-1 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">
                                    {{ $popupQuestion->is_active ? __('Hide') : __('Show') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif

        <!-- The fixed closing question: always last, never editable. -->
        @php($closing = App\Models\PopupQuestion::closing())

        <div class="rounded-2xl border border-indigo-200 bg-indigo-50/40 p-5 shadow-sm">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1 rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                    </svg>
                    {{ __('Fixed · always last') }}
                </span>
            </div>

            <h2 class="mt-2 text-base font-semibold text-slate-900">{{ $closing->question }}</h2>
            <div class="mt-2 flex gap-2">
                @foreach (App\Models\PopupQuestion::ANSWERS as $answer)
                    @if ($answer === $closing->correct_answer)
                        <span class="inline-flex items-center gap-1 rounded-md border border-emerald-300 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                            {{ __($answer) }}
                            <span class="sr-only">{{ __('(correct)') }}</span>
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-md border border-slate-200 px-2.5 py-0.5 text-xs font-medium text-slate-500">
                            {{ __($answer) }}
                        </span>
                    @endif
                @endforeach
            </div>

            <p class="mt-3 text-xs text-slate-500">
                {{ __('Customers always see this question at the end of the popup. It cannot be edited, hidden or deleted.') }}
            </p>
        </div>
    </div>
</x-app-layout>
