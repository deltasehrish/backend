<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Support\SecurityQuestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    /**
     * How many failed logins are allowed before the pair is locked out.
     */
    protected const MAX_ATTEMPTS = 10;

    /**
     * How long the lockout lasts, in seconds.
     */
    protected const DECAY_SECONDS = 60;

    /**
     * Register a new account and return a token for it.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $securityQuestion = Arr::pull($data, 'security_question');
        $securityAnswer = Arr::pull($data, 'security_answer');

        $user = new User($data);

        if (filled($securityQuestion) && filled($securityAnswer)) {
            $user->setSecurityQuestion($securityQuestion, $securityAnswer);
        }

        // Self-registered accounts are unverified until mail is configured;
        // they can sign in, but 'verified'-gated routes stay closed to them.
        $user->save();

        // Everyone who signs up gets the plain "User" role: no panel access,
        // just their own profile. An admin promotes them from /users later.
        $userRole = Role::firstOrCreate(
            ['name' => Role::USER],
            ['label' => 'User', 'description' => 'Regular user account']
        );
        $user->roles()->sync([$userRole->id]);

        $token = JWTAuth::fromUser($user);

        return $this->tokenResponse($user, $token, 201);
    }

    /**
     * Exchange credentials for a token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $this->ensureIsNotRateLimited($request);

        $token = Auth::guard('api')->attempt($request->only('email', 'password'));

        if ($token === false) {
            RateLimiter::hit($request->throttleKey(), self::DECAY_SECONDS);

            // One message for both bad email and bad password, so the endpoint
            // cannot be used to discover which addresses are registered.
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        RateLimiter::clear($request->throttleKey());

        /** @var User $user */
        $user = Auth::guard('api')->user();

        return $this->tokenResponse($user, $token);
    }

    /**
     * The signed-in user, with their roles and permissions.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => new UserResource($request->user()),
        ]);
    }

    /**
     * Invalidate the current token.
     */
    public function logout(): JsonResponse
    {
        try {
            // Blacklists the token so it stops working immediately, rather than
            // staying valid until it expires on its own.
            Auth::guard('api')->logout();
        } catch (JWTException) {
            // Already expired or malformed — the caller is logged out either way.
        }

        return response()->json(['message' => 'Logged out.']);
    }

    /**
     * Trade a valid (or recently expired) token for a fresh one.
     */
    public function refresh(): JsonResponse
    {
        try {
            $token = JWTAuth::parseToken()->refresh();
        } catch (JWTException) {
            return response()->json(['message' => 'The token could not be refreshed.'], 401);
        }

        /** @var User $user */
        $user = JWTAuth::setToken($token)->toUser();

        return $this->tokenResponse($user, $token);
    }

    /**
     * Step 1 of API password reset: look up the user's configured security question.
     */
    public function forgotPasswordQuestion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user || ! $user->hasSecurityQuestion()) {
            throw ValidationException::withMessages([
                'email' => ['No security question is set for this account. Please contact support.'],
            ]);
        }

        return response()->json([
            'data' => [
                'question' => $user->security_question,
            ],
        ]);
    }

    /**
     * Step 2 of API password reset: verify the security answer and set a new password.
     */
    public function forgotPasswordReset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'security_answer' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $email = Str::lower(trim($validated['email']));
        $throttleKey = 'api-sq-reset:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'security_answer' => ['Too many failed attempts. Please try again in '.max(1, (int) ceil($seconds / 60)).' minute(s).'],
            ]);
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user || ! $user->hasSecurityQuestion() || ! $user->matchesSecurityAnswer($validated['security_answer'])) {
            RateLimiter::hit($throttleKey, 900);

            throw ValidationException::withMessages([
                'security_answer' => ['The security answer does not match our records.'],
            ]);
        }

        RateLimiter::clear($throttleKey);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        event(new PasswordReset($user));

        return response()->json([
            'message' => 'Your password has been reset. You can sign in now.',
        ]);
    }

    /**
     * Return the signed-in user's security question status (never the answer).
     */
    public function securityQuestion(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'data' => [
                'has_question' => $user->hasSecurityQuestion(),
                'question' => $user->security_question,
                'updated_at' => $user->security_question_updated_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Set or update the signed-in user's security question after verifying current password.
     */
    public function updateSecurityQuestion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'security_question' => ['required', 'string', 'max:255', Rule::in(SecurityQuestion::LIST)],
            'security_answer' => ['required', 'string', 'min:2', 'max:255'],
        ]);

        /** @var User $user */
        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        $user->setSecurityQuestion($validated['security_question'], $validated['security_answer']);
        $user->save();

        return response()->json([
            'message' => 'Security question updated.',
            'data' => [
                'has_question' => true,
                'question' => $user->security_question,
                'updated_at' => $user->security_question_updated_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Stop repeated failed logins against the same email/IP pair.
     *
     * @throws ValidationException
     */
    protected function ensureIsNotRateLimited(LoginRequest $request): void
    {
        if (! RateLimiter::tooManyAttempts($request->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        throw ValidationException::withMessages([
            'email' => [__('auth.throttle', [
                'seconds' => $seconds = RateLimiter::availableIn($request->throttleKey()),
                'minutes' => ceil($seconds / 60),
            ])],
        ]);
    }

    /**
     * The response shape shared by register, login and refresh.
     */
    protected function tokenResponse(User $user, string $token, int $status = 200): JsonResponse
    {
        return response()->json([
            'data' => new UserResource($user),
            'token' => $token,
            'token_type' => 'bearer',
            // Seconds until the token expires, so the frontend can refresh ahead of time.
            'expires_in' => config('jwt.ttl') * 60,
        ], $status);
    }
}
