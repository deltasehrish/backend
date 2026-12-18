<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // The Blade back-office is mounted under /admin so one public
            // domain can serve three things: "/" is the Vercel frontend,
            // "/admin/*" is this panel and "/api/*" is the JSON API.
            //
            // Only the URIs move. Every route *name* stays as it was, so
            // route('dashboard') simply starts producing /admin/dashboard and
            // no controller or Blade view needs touching.
            Route::middleware('web')
                ->prefix('admin')
                ->group(base_path('routes/web.php'));

            // Through the public domain "/" is served by Vercel and never
            // reaches Laravel. It only fires when the origin is opened
            // directly (the *.onrender.com URL), so point it at the panel
            // rather than answering a bare 404.
            Route::middleware('web')->get('/', fn () => redirect()->route('dashboard'));

            // Pinged by .github/workflows/keep-alive.yml. Registered here, not
            // in routes/web.php, so it is served at /health rather than
            // /admin/health, and without the "web" group so a ping never
            // starts a session. It touches no database: it only proves PHP is
            // up and answering.
            Route::get('/health', fn () => response()->json([
                'status' => 'ok',
                'message' => 'Laravel application is running',
                'timestamp' => now()->toDateTimeString(),
            ]))->name('health');

            // Quick live database health check
            Route::get('/health/db', function () {
                try {
                    $t0 = microtime(true);
                    $users = \Illuminate\Support\Facades\DB::table('users')->count();
                    $ms = round((microtime(true) - $t0) * 1000, 2);

                    return response()->json([
                        'status' => 'connected',
                        'database' => config('database.default'),
                        'users' => $users,
                        'query_ms' => $ms,
                        'timestamp' => now()->toDateTimeString(),
                    ]);
                } catch (\Throwable $e) {
                    return response()->json([
                        'status' => 'error',
                        'message' => $e->getMessage(),
                    ], 500);
                }
            });
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
    $middleware->trustProxies(
        at: '*',
        headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR |
            \Illuminate\Http\Request::HEADER_X_FORWARDED_HOST |
            \Illuminate\Http\Request::HEADER_X_FORWARDED_PORT |
            \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO
    );

    $middleware->alias([
        'role' => App\Http\Middleware\EnsureUserHasRole::class,
        'customer' => App\Http\Middleware\EnsureUserIsCustomer::class,
        'employee' => App\Http\Middleware\EnsureUserIsEmployee::class,
    ]);

    // Refuse the wrong kind of account before route-model binding runs, so it
    // gets a 403 rather than learning which record IDs exist from 404s.
    $middleware->prependToPriorityList(
        before: Illuminate\Routing\Middleware\SubstituteBindings::class,
        prepend: App\Http\Middleware\EnsureUserIsCustomer::class,
    );
    $middleware->prependToPriorityList(
        before: Illuminate\Routing\Middleware\SubstituteBindings::class,
        prepend: App\Http\Middleware\EnsureUserIsEmployee::class,
    );
})
    ->withExceptions(function (Exceptions $exceptions): void {
        // API callers must always get JSON. Without this an expired token on an
        // /api route would be answered with a redirect to the login *page*,
        // which a fetch() in React cannot make sense of.
        $exceptions->shouldRenderJsonWhen(
            fn (Illuminate\Http\Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        // Surface JWT problems as a clean 401 instead of a 500.
        $exceptions->render(function (PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException $e, Illuminate\Http\Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'message' => $e instanceof PHPOpenSourceSaver\JWTAuth\Exceptions\TokenExpiredException
                    ? 'Your session has expired. Refresh the token or sign in again.'
                    : 'The token is missing or invalid.',
            ], 401);
        });

        // Handle API exceptions with proper HTTP status codes and formats
        $exceptions->render(function (\Throwable $e, Illuminate\Http\Request $request) {
            // Let Laravel natively handle validation and authentication
            if ($e instanceof \Illuminate\Validation\ValidationException || $e instanceof \Illuminate\Auth\AuthenticationException) {
                return null;
            }

            // Preserve HTTP exceptions (429 Too Many Requests, 404 Not Found, 403 Forbidden, etc.)
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                if ($request->is('api/*') || $request->expectsJson()) {
                    return response()->json([
                        'message' => $e->getMessage() ?: 'Request failed with status ' . $e->getStatusCode(),
                    ], $e->getStatusCode(), $e->getHeaders());
                }
                return null;
            }

            // Log unexpected server errors
            \Illuminate\Support\Facades\Log::error($e->getMessage(), ['trace' => $e->getTraceAsString()]);

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => config('app.debug') ? $e->getMessage() : 'An unexpected server error occurred.',
                    'error_type' => get_class($e),
                    'file' => config('app.debug') ? basename($e->getFile()) : null,
                    'line' => config('app.debug') ? $e->getLine() : null,
                ], 500);
            }
        });
    })->create();
