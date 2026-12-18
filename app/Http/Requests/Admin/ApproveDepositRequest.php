<?php

namespace App\Http\Requests\Admin;

use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ApproveDepositRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // What actually landed in the account, which is not always what the
            // customer typed — the admin credits the bank statement, not the form.
            'amount' => [
                'required',
                'string',
                'regex:/^\d{1,9}(\.\d{1,2})?$/',
                function (string $attribute, mixed $value, callable $fail) {
                    $paise = Money::toPaise($value);

                    if ($paise <= 0) {
                        $fail('The credited amount must be greater than zero.');
                    }

                    if ($paise > Money::MAX_PAISE) {
                        $fail('That amount looks wrong — it exceeds the per-deposit ceiling.');
                    }
                },
            ],
            'title' => ['nullable', 'string', 'max:120'],
            'admin_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * The credited amount in paise.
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
        ];
    }
}
