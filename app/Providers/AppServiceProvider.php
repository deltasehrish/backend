<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Uploads;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->warnIfUploadsAreNotPersistent();

        View::share('tz', config('app.display_timezone'));

        if (config('app.url') && ! str_contains(config('app.url'), 'localhost')) {
            URL::forceRootUrl(config('app.url'));
        }

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::before(function (User $user, string $ability) {
            if (! str_contains($ability, '.')) {
                return null;
            }

            return $user->hasPermission($ability) ? true : null;
        });
    }

    /**
     * Say loudly, once per boot, that uploads are pointed at storage that will
     * not survive a restart.
     *
     * This only reports. Refusing to boot here was worse than the problem it
     * guarded: it took sign-in, the dashboard and the whole API down over a
     * setting that only matters when a file is written — and it left no way in
     * to fix the setting. Uploads::store() is what actually refuses, so the
     * damage stays with the one action that would cause it.
     *
     * Skipped on the console because APP_ENV falls back to "production" when no
     * environment is present at all, which is the situation inside a Docker
     * build: `composer dump-autoload` fires artisan package:discover with no
     * .env, and this would cry wolf on every image build.
     */
    protected function warnIfUploadsAreNotPersistent(): void
    {
        if ($this->app->runningInConsole() || Uploads::isPersistent()) {
            return;
        }

        Log::critical('Uploads are not persistent.', [
            'upload_disk' => Uploads::disk(),
            'detail' => 'Files written here are wiped on every deploy and restart. '
                .'Set UPLOAD_DISK=cloudinary and CLOUDINARY_URL.',
        ]);
    }
}
