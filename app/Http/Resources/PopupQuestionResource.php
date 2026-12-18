<?php

namespace App\Http\Resources;

use App\Models\PopupQuestion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\PopupQuestion
 */
class PopupQuestionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Null for the fixed closing question, which has no row.
            'id' => $this->id,
            'question' => $this->question,
            // Always the same two buttons; the frontend renders one per entry.
            'answers' => PopupQuestion::ANSWERS,
            // One of the two above. Reveal it after the customer has picked.
            'correct_answer' => $this->correct_answer,
            'sort_order' => $this->sort_order,
            'is_fixed' => ! $this->exists,
        ];
    }
}
