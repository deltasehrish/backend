<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class UploadController extends Controller
{
    private const ALLOWED_MIME_TYPES = [
        'image/png',
        'image/jpeg',
        'image/jpg',
        'image/webp',
        'image/gif',
    ];

    public function show(string $path): Response
    {
        $normalized = ltrim(str_replace('\\', '/', $path), '/');

        if ($normalized === '' || str_contains($normalized, '..')) {
            abort(404);
        }

        $file = DB::table('uploaded_files')
            ->where('path', $normalized)
            ->first(['mime_type', 'content']);

        if (! $file) {
            abort(404);
        }

        $bytes = base64_decode((string) $file->content, true);

        if ($bytes === false) {
            abort(500);
        }

        $mimeType = strtolower((string) ($file->mime_type ?: 'application/octet-stream'));
        $contentType = in_array($mimeType, self::ALLOWED_MIME_TYPES, true)
            ? $mimeType
            : 'application/octet-stream';

        return response($bytes, 200, [
            'Content-Type' => $contentType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
