<?php

namespace App\Http\Requests\Admin;

use App\Models\TradingRequest;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CompleteTradingRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Signed: a losing run settles for less than the stake. Prefix with
            // a minus sign to record a loss.
            'profit' => [
                'required',
                'string',
                'regex:/^-?\d{1,9}(\.\d{1,2})?$/',
                function (string $attribute, mixed $value, callable $fail) {
                    $profit = Money::toPaise($value);
                    $stake = $this->trade()->amount_paise;

                    // A run cannot lose more than the customer put in — that
                    // would push the wallet below zero.
                    if ($profit < -$stake) {
                        $fail(sprintf('A loss cannot exceed the staked %s.', Money::format($stake)));
                    }

                    if ($profit > Money::MAX_PAISE) {
                        $fail('That profit figure looks wrong — it exceeds the per-settlement ceiling.');
                    }
                },
            ],
            'admin_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * The run being settled.
     */
    public function trade(): TradingRequest
    {
        return $this->route('tradingRequest');
    }

    /**
     * The signed profit in paise.
     */
    public function paise(): int
    {
        return Money::toPaise($this->validated('profit'));
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'profit.regex' => 'Enter the profit in rupees, e.g. 1200 or 1200.50. Use -1200 to record a loss.',
        ];
    }
}
