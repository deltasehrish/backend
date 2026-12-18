<?php

namespace App\Http\Requests\Admin;

use App\Models\PopupQuestion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePopupQuestionRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:255'],
            'correct_answer' => ['required', Rule::in(PopupQuestion::ANSWERS)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * The attributes to write to the model.
     *
     * @return array<string, mixed>
     */
    public function questionAttributes(): array
    {
        return [
            'question' => $this->validated('question'),
            'correct_answer' => $this->validated('correct_answer'),
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
            'is_active' => $this->boolean('is_active'),
        ];
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'question.required' => 'Enter the question customers will read.',
            'correct_answer.required' => 'Choose whether Yes or No is the correct answer.',
            'correct_answer.in' => 'The correct answer must be Yes or No.',
        ];
    }
}
