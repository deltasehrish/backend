<?php

namespace App\Http\Requests\Api;

use App\Models\DepositRequest;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepositRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => [
                'required',
                'string',
                'regex:/^\d{1,9}(\.\d{1,2})?$/',
                function (string $attribute, mixed $value, callable $fail) {
                    $paise = Money::toPaise($value);

                    if ($paise <= 0) {
                        $fail('Enter the amount you paid.');
                    }

                    if ($paise > Money::MAX_PAISE) {
                        $fail('That amount is larger than this form accepts.');
                    }
                },
            ],

            // The UPI reference is what the admin matches against the bank
            // statement. Optional. When given, unique across the table so one
            // payment cannot be claimed twice.
            'reference' => [
                'nullable',
                'string',
                'max:60',
                Rule::unique(DepositRequest::class, 'reference'),
            ],

            'payer_name' => ['nullable', 'string', 'max:255'],
            'payer_upi_id' => ['nullable', 'string', 'max:255'],
            'paid_at' => ['nullable', 'date', 'before_or_equal:now'],
            'screenshot' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ];
    }

    /**
     * The claimed amount in paise.
     */
    public function paise(): int
    {
        return Money::toPaise($this->validated('amount'));
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.regex' => 'Enter the amount in rupees, e.g. 2500 or 2500.50.',
            'reference.unique' => 'This transaction reference has already been submitted.',
        ];
    }
}
