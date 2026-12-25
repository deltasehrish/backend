<section>
    <header>
        <h2 class="text-base font-semibold text-slate-900">
            {{ __('Security Question') }}
        </h2>

        <p class="mt-1 text-sm text-slate-500">
            {{ __('Set a security question so you can reset your password even if email delivery is unavailable. Answers are stored securely hashed and checked case-insensitively.') }}
        </p>

        @if ($user->hasSecurityQuestion())
            <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                {{ __('Configured') }}
                @if ($user->security_question_updated_at)
                    · {{ __('Updated') }} {{ $user->security_question_updated_at->diffForHumans() }}
                @endif
            </p>
        @else
            <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">
                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                {{ __('Not set yet — recommended so you can recover access.') }}
            </p>
        @endif
    </header>

    <form method="post" action="{{ route('profile.security-question.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('put')

        <div>
            <x-input-label for="security_question" :value="__('Security question')" />
            <select id="security_question" name="security_question" required
                    class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                <option value="">{{ __('Select a security question...') }}</option>
                @foreach (App\Support\SecurityQuestion::LIST as $question)
                    <option value="{{ $question }}" @selected(old('security_question', $user->security_question) === $question)>
                        {{ $question }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->updateSecurityQuestion->get('security_question')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="security_answer" :value="__('Security answer')" />
            <x-text-input id="security_answer" name="security_answer" type="text" class="mt-1.5"
                          required autocomplete="off"
                          placeholder="{{ $user->hasSecurityQuestion() ? __('Enter a new answer to update') : __('Enter your answer') }}" />
            <x-input-error :messages="$errors->updateSecurityQuestion->get('security_answer')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="sq_current_password" :value="__('Current password')" />
            <x-text-input id="sq_current_password" name="current_password" type="password" class="mt-1.5"
                          required autocomplete="current-password" placeholder="••••••••" />
            <x-input-error :messages="$errors->updateSecurityQuestion->get('current_password')" class="mt-2" />
        </div>

        <div class="flex items-center gap-3 pt-1">
            <x-primary-button>{{ __('Save Security Question') }}</x-primary-button>

            @if (session('status') === 'security-question-updated')
                <p x-data="{ show: true }" x-show="show" x-transition
                   x-init="setTimeout(() => show = false, 2500)"
                   class="text-sm font-medium text-emerald-600">{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
