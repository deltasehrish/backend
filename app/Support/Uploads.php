<?php

namespace App\Support;

use Cloudinary\Cloudinary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final class Uploads
{
    public static function disk(): string
    {
        $disk = config('filesystems.uploads');

        if ($disk === 'cloudinary' && blank(config('filesystems.disks.cloudinary.url'))) {
            return 'public';
        }

        return $disk ?: 'public';
    }

    public static function isPersistent(): bool
    {
        $disk = self::disk();

        if ($disk === 'cloudinary') {
            return ! blank(config('filesystems.disks.cloudinary.url'));
        }

        return true;
    }

    public static function store(UploadedFile $file, string $directory): string
    {
        $disk = self::disk();

        if ($disk === 'database') {
            return self::storeInDatabase($file, $directory);
        }

        return $file->store($directory, $disk);
    }

    public static function delete(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        $disk = self::disk();

        if ($disk === 'database') {
            $normalized = ltrim(str_replace('\\', '/', $path), '/');
            DB::table('uploaded_files')->where('path', $normalized)->delete();

            return;
        }

        Storage::disk($disk)->delete($path);
    }

    public static function url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $disk = self::disk();

        if ($disk === 'database') {
            $normalized = ltrim(str_replace('\\', '/', $path), '/');

            return rtrim((string) config('app.url'), '/').'/api/uploads/'.$normalized;
        }

        if ($disk === 'cloudinary' && ! blank(config('filesystems.disks.cloudinary.url'))) {
            return self::cloudinaryUrl($path);
        }

        return Storage::disk('public')->url($path);
    }

    private static function storeInDatabase(UploadedFile $file, string $directory): string
    {
        $realPath = $file->getRealPath();

        if ($realPath === false) {
            throw new RuntimeException('Could not read uploaded file.');
        }

        $bytes = file_get_contents($realPath);

        if ($bytes === false) {
            throw new RuntimeException('Could not read uploaded file contents.');
        }

        $dir = trim(str_replace('\\', '/', $directory), '/');
        $extension = strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin'));
        $extension = preg_replace('/[^a-z0-9]/', '', $extension) ?: 'bin';
        $filename = Str::random(40).'.'.$extension;
        $path = ($dir !== '' ? $dir.'/' : '').$filename;
        $mimeType = (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream');
        $now = now();

        DB::table('uploaded_files')->updateOrInsert(
            ['path' => $path],
            [
                'mime_type' => $mimeType,
                'content' => base64_encode($bytes),
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return $path;
    }

    private static function cloudinaryUrl(string $path): string
    {
        $cloudinary = app(Cloudinary::class);
        $cloudinary->configuration->url->analytics(false);
        $cloudinary->configuration->url->forceVersion(false);

        return $cloudinary->image(str_replace('\\', '/', $path))->toUrl();
    }
}
