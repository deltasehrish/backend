<?php

namespace App\Http\Requests\Admin;

use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdjustWalletRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'direction' => ['required', Rule::in(['credit', 'debit'])],

            'amount' => [
                'required',
                'string',
                'regex:/^\d{1,9}(\.\d{1,2})?$/',
                function (string $attribute, mixed $value, callable $fail) {
                    $paise = Money::toPaise($value);

                    if ($paise <= 0) {
                        $fail('The amount must be greater than zero.');
                    }

                    if ($paise > Money::MAX_PAISE) {
                        $fail('That amount looks wrong — it exceeds the per-adjustment ceiling.');
                    }
                },
            ],

            // The headline the customer sees on their ledger, e.g. "Diwali bonus".
            'title' => ['required', 'string', 'min:2', 'max:120'],

            // Required, and deliberately so: a manual movement with no stated
            // reason is unauditable, and this is the one path into a wallet
            // that no customer action can explain.
            'reason' => ['required', 'string', 'min:4', 'max:255'],
        ];
    }

    /**
     * The adjustment amount in paise.
     */
    public function paise(): int
    {
        return Money::toPaise($this->validated('amount'));
    }

    /**
     * Whether this adds money rather than taking it away.
     */
    public function isCredit(): bool
    {
        return $this->validated('direction') === 'credit';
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
            'title.required' => 'Give this entry a title — it is what the customer sees on their ledger.',
            'reason.required' => 'Record why you are moving this money — it goes on the ledger.',
        ];
    }
}
