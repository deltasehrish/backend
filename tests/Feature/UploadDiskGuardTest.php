<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use App\Support\Uploads;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use ReflectionProperty;
use RuntimeException;
use Tests\TestCase;

/**
 * Uploads must not be written to storage that a restart wipes — and finding
 * that out must not take the whole site down.
 */
class UploadDiskGuardTest extends TestCase
{
    /**
     * Pretend the app is deployed rather than running locally.
     */
    protected function asProduction(string $disk, ?string $cloudinaryUrl = null): void
    {
        $this->app['env'] = 'production';

        config([
            'filesystems.uploads' => $disk,
            'filesystems.disks.cloudinary.url' => $cloudinaryUrl,
        ]);
    }

    public function test_a_local_disk_is_not_persistent_in_production(): void
    {
        $this->asProduction('public');

        $this->assertFalse(Uploads::isPersistent());
    }

    public function test_cloudinary_without_credentials_is_not_persistent(): void
    {
        // An empty string passes the package's isset() check, so it has to be
        // caught here rather than left to fail deep inside the SDK.
        $this->asProduction('cloudinary', '');

        $this->assertFalse(Uploads::isPersistent());
    }

    public function test_a_configured_cloudinary_disk_is_persistent(): void
    {
        $this->asProduction('cloudinary', 'cloudinary://key:secret@cloud');

        $this->assertTrue(Uploads::isPersistent());
    }

    public function test_local_development_is_left_alone(): void
    {
        // The whole point of the local setup is a public disk and no
        // Cloudinary account.
        config(['filesystems.uploads' => 'public']);

        $this->assertTrue(Uploads::isPersistent());
    }

    public function test_storing_a_file_is_refused_when_it_would_be_lost(): void
    {
        $this->asProduction('public');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('wiped on every deploy');

        Uploads::store(UploadedFile::fake()->image('qr.png'), 'payment-qr');
    }

    public function test_a_misconfigured_upload_disk_does_not_take_the_site_down(): void
    {
        // The regression that matters: throwing here once 500'd every route,
        // including the sign-in page needed to fix the setting. PHPUnit is
        // itself a console run, so the web path has to be forced to be tested
        // at all — without this the assertion passes for the wrong reason.
        $this->asProduction('public');
        $this->pretendWeAreServingHttp();

        $this->assertFalse($this->app->runningInConsole());
        $this->assertFalse(Uploads::isPersistent());

        Log::spy();

        (new AppServiceProvider($this->app))->boot();

        // Reported rather than raised.
        Log::shouldHaveReceived('critical')->once();
    }

    /**
     * Flip the cached console flag the framework resolved at bootstrap.
     */
    protected function pretendWeAreServingHttp(): void
    {
        $flag = new ReflectionProperty($this->app, 'isRunningInConsole');
        $flag->setAccessible(true);
        $flag->setValue($this->app, false);
    }

    public function test_booting_from_the_console_never_throws(): void
    {
        // The Docker build runs `composer dump-autoload`, which fires artisan
        // package:discover with no .env present — and APP_ENV falls back to
        // "production" in that state.
        $this->asProduction('public');

        $this->assertTrue($this->app->runningInConsole());

        (new AppServiceProvider($this->app))->boot();
    }
}
