<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeIncentiveController extends Controller
{
    /**
     * How many incentives the employee has been given. An incentive has no
     * amount or reason, so the count is all there is.
     */
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json([
            'data' => [
                'count' => $request->user()->incentives()->count(),
            ],
        ]);
    }
}
