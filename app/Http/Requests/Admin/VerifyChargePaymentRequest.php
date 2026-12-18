<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VerifyChargePaymentRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Both outcomes go through one route so the two buttons on the
            // payout screen cannot drift apart.
            'decision' => ['required', 'in:verify,reject'],
            'admin_note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
