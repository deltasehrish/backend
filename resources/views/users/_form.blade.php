@csrf

<div class="space-y-8">
    <!-- Details -->
    <section>
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">{{ __('Details') }}</h2>

        <div class="mt-4 grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <x-input-label for="name" :value="__('Full name')" />
                <x-text-input id="name" name="name" type="text" class="mt-1.5"
                              :value="old('name', $user->name)" required autofocus autocomplete="name"
                              placeholder="{{ __('e.g. Priya Sharma') }}" />
                <x-input-error class="mt-2" :messages="$errors->get('name')" />
            </div>

            <div>
                <x-input-label for="email" :value="__('Email')" />
                <x-text-input id="email" name="email" type="email" class="mt-1.5"
                              :value="old('email', $user->email)" required autocomplete="email"
                              placeholder="you@example.com" />
                <x-input-error class="mt-2" :messages="$errors->get('email')" />
            </div>

            <div>
                <x-input-label for="mobile_number" :value="__('Mobile number')" />
                <x-text-input id="mobile_number" name="mobile_number" type="text" class="mt-1.5"
                              :value="old('mobile_number', $user->mobile_number)" required autocomplete="tel"
                              placeholder="9876543210" />
                <x-input-error class="mt-2" :messages="$errors->get('mobile_number')" />
            </div>
        </div>
    </section>

    <!-- Roles -->
    <section class="border-t border-slate-200 pt-8">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">{{ __('Roles') }}</h2>
        <p class="mt-1 text-sm text-slate-500">{{ __('Roles decide what this user can reach in the panel.') }}</p>

        <div class="mt-4 space-y-3">
            @foreach ($roles as $role)
                @php
                    $checked = in_array($role->id, old('roles', $selectedRoles), false);
                @endphp

                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-indigo-300 hover:bg-indigo-50/40 has-[:checked]:border-indigo-400 has-[:checked]:bg-indigo-50/60">
                    <input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked($checked)
                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500/30">

                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-slate-900">{{ $role->label }}</span>
                        <span class="mt-0.5 block text-sm text-slate-500">{{ $role->description }}</span>
                    </span>
                </label>
            @endforeach
        </div>

        <x-input-error class="mt-2" :messages="$errors->get('roles')" />
    </section>

    <!-- Password -->
    <section class="border-t border-slate-200 pt-8">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">{{ __('Password') }}</h2>

        @if ($user->exists)
            <p class="mt-1 text-sm text-slate-500">{{ __('Leave both fields blank to keep the current password.') }}</p>
        @endif

        <div class="mt-4 grid gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="password" :value="__('Password')" />
                <x-text-input id="password" name="password" type="password" class="mt-1.5"
                              :required="! $user->exists" autocomplete="new-password" placeholder="••••••••" />
                <x-input-error class="mt-2" :messages="$errors->get('password')" />
            </div>

            <div>
                <x-input-label for="password_confirmation" :value="__('Confirm password')" />
                <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1.5"
                              :required="! $user->exists" autocomplete="new-password" placeholder="••••••••" />
                <x-input-error class="mt-2" :messages="$errors->get('password_confirmation')" />
            </div>
        </div>
    </section>

    <!-- Security Question (optional) -->
    <section class="border-t border-slate-200 pt-8">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">{{ __('Security Question') }}</h2>
        <p class="mt-1 text-sm text-slate-500">
            @if ($user->exists)
                {{ __('Optional. Leave answer blank to keep the existing security question.') }}
                @if ($user->hasSecurityQuestion())
                    <span class="font-medium text-emerald-700">{{ __('Currently configured.') }}</span>
                @else
                    <span class="font-medium text-amber-700">{{ __('Not set yet.') }}</span>
                @endif
            @else
                {{ __('Optional. Allows this user to reset their password without email.') }}
            @endif
        </p>

        <div class="mt-4 grid gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="security_question" :value="__('Question')" />
                <select id="security_question" name="security_question"
                        class="mt-1.5 block w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                    <option value="">{{ __('— Select a question —') }}</option>
                    @foreach (App\Support\SecurityQuestion::LIST as $question)
                        <option value="{{ $question }}" @selected(old('security_question', $user->security_question) === $question)>
                            {{ $question }}
                        </option>
                    @endforeach
                </select>
                <x-input-error class="mt-2" :messages="$errors->get('security_question')" />
            </div>

            <div>
                <x-input-label for="security_answer" :value="__('Answer')" />
                <x-text-input id="security_answer" name="security_answer" type="text" class="mt-1.5"
                              autocomplete="off" placeholder="{{ __('Enter answer') }}" />
                <x-input-error class="mt-2" :messages="$errors->get('security_answer')" />
            </div>
        </div>
    </section>
</div>

<div class="mt-8 flex items-center justify-end gap-3 border-t border-slate-200 pt-6">
    <a href="{{ route('users.index') }}"
       class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">
        {{ __('Cancel') }}
    </a>

    <x-primary-button>{{ $submitLabel }}</x-primary-button>
</div>
