<?php

namespace App\Support;

use Cloudinary\Cloudinary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Where uploaded images live, and how to link to them.
 *
 * Every upload in the app — payment QR codes, deposit proof screenshots — goes
 * through the disk named by config('filesystems.uploads'). Locally that is the
 * "public" disk; in production it must be "cloudinary", because the container
 * filesystem on Render is wiped on every deploy and restart and takes anything
 * written to a local disk with it.
 */
final class Uploads
{
    /**
     * The disk uploads are written to and read from.
     */
    public static function disk(): string
    {
        $disk = config('filesystems.uploads');
        if ($disk === 'cloudinary' && blank(config('filesystems.disks.cloudinary.url'))) {
            return 'public';
        }

        return $disk ?: 'public';
    }

    /**
     * Whether uploads written now will still be there later.
     */
    public static function isPersistent(): bool
    {
        $disk = self::disk();

        if ($disk === 'cloudinary') {
            return ! blank(config('filesystems.disks.cloudinary.url'));
        }

        return true;
    }

    /**
     * Store an uploaded file.
     */
    public static function store(UploadedFile $file, string $directory): string
    {
        $disk = self::disk();

        return $file->store($directory, $disk);
    }

    /**
     * A URL the browser can load the given stored path from, or null when
     * nothing was uploaded.
     */
    public static function url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $disk = self::disk();

        if ($disk === 'cloudinary' && ! blank(config('filesystems.disks.cloudinary.url'))) {
            return self::cloudinaryUrl($path);
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Build a Cloudinary delivery URL without calling Cloudinary.
     *
     * The storage adapter's own url() fetches the address through the Admin
     * API, which means a network round-trip every single time an image is
     * rendered. The QR code is read on every customer deposit page load and
     * twelve at a time on the admin listing, so that would burn the Admin API
     * rate limit on page views alone.
     *
     * Delivery URLs are deterministic, so the SDK can assemble one locally.
     * Both upload paths are validated down to png/jpg/webp, so the resource
     * type is always "image" — matching what the adapter uploads them as.
     */
    private static function cloudinaryUrl(string $path): string
    {
        $cloudinary = app(Cloudinary::class);

        // Version pinning and the analytics query string add nothing here and
        // only make the stored URLs harder to read.
        $cloudinary->configuration->url->analytics(false);
        $cloudinary->configuration->url->forceVersion(false);

        // The adapter uploads under the path minus its extension, so passing
        // the full path back gives that same public ID plus a format hint.
        return $cloudinary->image(str_replace('\\', '/', $path))->toUrl();
    }
}
