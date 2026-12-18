<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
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
        $user = new User($request->validated());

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
