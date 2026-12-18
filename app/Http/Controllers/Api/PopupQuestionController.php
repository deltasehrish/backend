<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PopupQuestionResource;
use App\Models\PopupQuestion;
use Illuminate\Http\JsonResponse;

class PopupQuestionController extends Controller
{
    /**
     * The questions and answers shown in the popup when the app opens, in
     * order, always ending on the fixed "ready for AI trading" question.
     */
    public function __invoke(): JsonResponse
    {
        $data = \Illuminate\Support\Facades\Cache::remember('popup_questions_active_json', 86400, function () {
            $questions = PopupQuestion::query()->active()->ordered()->get()
                ->push(PopupQuestion::closing());

            return PopupQuestionResource::collection($questions)->resolve();
        });

        return response()->json(['data' => $data])
            ->header('Cache-Control', 'public, max-age=300, stale-while-revalidate=600');
    }
}
