<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PerformanceWarningResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PerformanceWarningController extends Controller
{
    /**
     * The employee's own performance warnings, oldest first, so the first
     * entry is warning 1.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $warnings = $request->user()->performanceWarnings()->get();

        return response()->json([
            'data' => PerformanceWarningResource::collection($warnings),
            'meta' => [
                'count' => $warnings->count(),
            ],
        ]);
    }
}
