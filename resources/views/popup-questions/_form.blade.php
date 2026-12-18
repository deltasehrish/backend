@csrf

<div class="space-y-6">
    <div>
        <x-input-label for="question" :value="__('Question')" />
        <x-text-input id="question" name="question" type="text" class="mt-1 block w-full" required
                      :value="old('question', $popupQuestion->question)" placeholder="{{ __('e.g. How do I start trading?') }}" />
        <x-input-error :messages="$errors->get('question')" class="mt-2" />
    </div>

    <div>
        <x-input-label :value="__('Correct answer')" />
        <p class="mt-1 text-xs text-slate-500">
            {{ __('Customers choose Yes or No. Once they pick, the popup shows them which one is correct.') }}
        </p>

        @php($selected = old('correct_answer', $popupQuestion->exists ? $popupQuestion->correct_answer : null))

        <div class="mt-3 flex gap-3">
            @foreach (App\Models\PopupQuestion::ANSWERS as $answer)
                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2 transition has-[:checked]:border-emerald-400 has-[:checked]:bg-emerald-50 has-[:checked]:ring-1 has-[:checked]:ring-emerald-200">
                    <input type="radio" name="correct_answer" value="{{ $answer }}" required
                           @checked($selected === $answer)
                           class="border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span class="text-sm font-medium text-slate-900">{{ __($answer) }}</span>
                </label>
            @endforeach
        </div>

        <x-input-error :messages="$errors->get('correct_answer')" class="mt-2" />
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="sort_order" :value="__('Order')" />
            <x-text-input id="sort_order" name="sort_order" type="number" min="0" max="999" class="mt-1 block w-full"
                          :value="old('sort_order', $popupQuestion->exists ? $popupQuestion->sort_order : ($nextSortOrder ?? 0))" />
            <p class="mt-1 text-xs text-slate-500">{{ __('Lowest number is shown first.') }}</p>
            <x-input-error :messages="$errors->get('sort_order')" class="mt-2" />
        </div>

        <div class="flex items-end">
            <label class="flex items-center gap-2 pb-2">
                <input type="checkbox" name="is_active" value="1"
                       @checked(old('is_active', $popupQuestion->exists ? $popupQuestion->is_active : true))
                       class="rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span class="text-sm text-slate-700">{{ __('Show this question to customers') }}</span>
            </label>
        </div>
    </div>
</div>

<div class="mt-8 flex items-center gap-3 border-t border-slate-100 pt-6">
    <x-primary-button>{{ $submitLabel }}</x-primary-button>

    <a href="{{ route('popup-questions.index') }}"
       class="text-sm font-medium text-slate-500 transition hover:text-slate-800">
        {{ __('Cancel') }}
    </a>
</div>
