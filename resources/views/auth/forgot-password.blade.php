<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('Reset password') }}</h2>
        <p class="mt-1 text-sm text-slate-500">
            @if (! empty($securityQuestion))
                {{ __('Answer your security question to set a new password.') }}
            @else
                {{ __('Enter your email address to answer your security question and reset your password.') }}
            @endif
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if (! empty($securityQuestion))
        <form method="POST" action="{{ route('password.question.reset') }}" class="space-y-4">
            @csrf

            <input type="hidden" name="email" value="{{ $email }}">
            <input type="hidden" name="security_question_display" value="{{ $securityQuestion }}">

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Account') }}</p>
                <p class="mt-0.5 text-sm font-medium text-slate-900">{{ $email }}</p>
                <p class="mt-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Security question') }}</p>
                <p class="mt-0.5 text-sm font-medium text-slate-900">{{ $securityQuestion }}</p>
            </div>

            <div>
                <x-input-label for="security_answer" :value="__('Your answer')" />
                <x-text-input id="security_answer" class="mt-1.5" type="text" name="security_answer"
                              required autofocus autocomplete="off" placeholder="{{ __('Enter your answer') }}" />
                <x-input-error :messages="$errors->get('security_answer')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password" :value="__('New password')" />
                <x-text-input id="password" class="mt-1.5" type="password" name="password"
                              required autocomplete="new-password" placeholder="••••••••" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password_confirmation" :value="__('Confirm new password')" />
                <x-text-input id="password_confirmation" class="mt-1.5" type="password" name="password_confirmation"
                              required autocomplete="new-password" placeholder="••••••••" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>

            <x-primary-button class="w-full py-2.5">
                {{ __('Reset Password') }}
            </x-primary-button>

            <div class="text-center pt-1">
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                    {{ __('Use a different email') }}
                </a>
            </div>
        </form>
    @else
        <form method="POST" action="{{ route('password.question') }}" class="space-y-5">
            @csrf

            <div>
                <x-input-label for="email" :value="__('Email')" />
                <x-text-input id="email" class="mt-1.5" type="email" name="email" :value="$email"
                              required autofocus autocomplete="username" placeholder="you@example.com" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <x-primary-button class="w-full py-2.5">
                {{ __('Continue') }}
            </x-primary-button>
        </form>

        <details class="mt-6 border-t border-slate-200 pt-4">
            <summary class="cursor-pointer text-xs font-medium text-slate-500 hover:text-slate-700">
                {{ __('Use email reset link instead') }}
            </summary>
            <form method="POST" action="{{ route('password.email') }}" class="mt-3 space-y-3">
                @csrf
                <div>
                    <x-input-label for="email_link" :value="__('Email')" />
                    <x-text-input id="email_link" class="mt-1" type="email" name="email" :value="old('email')"
                                  required placeholder="you@example.com" />
                </div>
                <x-secondary-button type="submit" class="w-full justify-center">
                    {{ __('Email Password Reset Link') }}
                </x-secondary-button>
            </form>
        </details>
    @endif

    <div class="mt-6 border-t border-slate-200 pt-4 text-center">
        <a href="{{ route('login') }}" class="text-sm font-medium text-indigo-600 transition hover:text-indigo-500">
            {{ __('Back to sign in') }}
        </a>
    </div>
</x-guest-layout>
