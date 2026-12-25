<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    protected const MAX_RESET_ATTEMPTS = 5;

    protected const RESET_DECAY_SECONDS = 900;

    /**
     * Display the password reset view (security question first, with email fallback).
     */
    public function create(Request $request): View
    {
        return view('auth.forgot-password', [
            'email' => session('reset_email', old('email', $request->query('email', ''))),
            'securityQuestion' => session('security_question'),
        ]);
    }

    /**
     * Step 1: Look up the security question configured for the given email.
     */
    public function lookupQuestion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user || ! $user->hasSecurityQuestion()) {
            return back()
                ->withInput(['email' => $email])
                ->withErrors([
                    'email' => __('No security question is configured for that account. Please contact an administrator.'),
                ]);
        }

        return redirect()
            ->route('password.request')
            ->with('reset_email', $user->email)
            ->with('security_question', $user->security_question);
    }

    /**
     * Step 2: Verify the security answer and reset the password.
     *
     * @throws ValidationException
     */
    public function resetByQuestion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'security_answer' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $email = Str::lower(trim($validated['email']));
        $throttleKey = 'admin-sq-reset:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_RESET_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->with('reset_email', $email)
                ->with('security_question', $request->input('security_question_display'))
                ->withErrors([
                    'security_answer' => __('Too many failed attempts. Please try again in :minutes minutes.', [
                        'minutes' => max(1, (int) ceil($seconds / 60)),
                    ]),
                ]);
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user || ! $user->hasSecurityQuestion() || ! $user->matchesSecurityAnswer($validated['security_answer'])) {
            RateLimiter::hit($throttleKey, self::RESET_DECAY_SECONDS);

            return redirect()
                ->route('password.request')
                ->with('reset_email', $email)
                ->with('security_question', $user?->hasSecurityQuestion() ? $user->security_question : $request->input('security_question_display'))
                ->withErrors([
                    'security_answer' => __('The security answer does not match our records.'),
                ]);
        }

        RateLimiter::clear($throttleKey);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        event(new PasswordReset($user));

        return redirect()->route('login')
            ->with('status', __('Your password has been reset. Please sign in with your new password.'));
    }

    /**
     * Handle an incoming password reset link request (email fallback).
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
