<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    /**
     * Return public platform settings to the frontend application.
     */
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'data' => Setting::getPublicSettings(),
        ])->header('Cache-Control', 'public, max-age=300, stale-while-revalidate=600');
    }
}
