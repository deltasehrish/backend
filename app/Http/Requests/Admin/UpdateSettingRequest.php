<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'whatsapp_number' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^[\+]?[\d\s\-\(\)]+$/',
            ],
        ];
    }

    /**
     * Custom error messages for validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'whatsapp_number.regex' => 'The WhatsApp number must contain only numbers, optional plus sign, and dashes or spaces.',
            'whatsapp_number.max' => 'The WhatsApp number may not exceed 30 characters.',
        ];
    }
}
