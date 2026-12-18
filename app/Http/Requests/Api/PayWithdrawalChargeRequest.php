<?php

namespace App\Http\Requests\Api;

use App\Models\WithdrawalChargePayment;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayWithdrawalChargeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // The withdrawal the charges are being paid towards. Percentage
            // charges are worked out against it, so it is required even though
            // no payout request exists yet.
            'amount' => [
                'required',
                'string',
                'regex:/^\d{1,9}(\.\d{1,2})?$/',
                function (string $attribute, mixed $value, callable $fail) {
                    if (Money::toPaise($value) <= 0) {
                        $fail('Enter the amount you want to withdraw.');
                    }
                },
            ],

            // Deliberately the same shape as the deposit form: the customer is
            // doing the same thing — paying a QR in their UPI app and telling
            // us about it — and the admin matches both against one statement.
            //
            // Optional: a customer can close the popup without one, and the
            // admin matches the payment by its amount and payer instead.
            //
            // When given it is unique for the same reason a deposit reference
            // is: one payment, one claim. It also stops the same UTR being
            // pasted into every popup to pay a single charge once. Rows left
            // without one are stored as NULL, which the unique index ignores.
            'reference' => [
                'nullable',
                'string',
                'max:60',
                Rule::unique(WithdrawalChargePayment::class, 'reference'),
            ],

            'payer_name' => ['nullable', 'string', 'max:255'],
            'payer_upi_id' => ['nullable', 'string', 'max:255'],
            'paid_at' => ['nullable', 'date', 'before_or_equal:now'],
            'screenshot' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ];
    }

    /**
     * The withdrawal amount the charge is quoted against, in paise.
     */
    public function withdrawalPaise(): int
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
            'screenshot.max' => 'The screenshot may not be larger than 4 MB.',
        ];
    }
}
