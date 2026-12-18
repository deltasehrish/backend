<?php

namespace App\Http\Requests\Admin;

use App\Enums\ChargeType;
use App\Models\Role;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWithdrawalChargeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // What the customer reads at the top of the popup — "GST",
            // "Platform fee". There is no default copy in the codebase on
            // purpose: the desk decides what it is collecting.
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:2000'],

            'type' => ['required', Rule::enum(ChargeType::class)],

            // Entered in rupees and converted on the way in; only one of the
            // two applies, decided by the type above.
            'amount' => [
                'nullable',
                'required_if:type,fixed',
                'string',
                'regex:/^\d{1,9}(\.\d{1,2})?$/',
            ],
            'percent' => [
                'nullable',
                'required_if:type,percent',
                'numeric',
                'min:0.01',
                'max:100',
            ],

            'image' => [$this->imageRule(), 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'upi_id' => ['nullable', 'string', 'max:255'],

            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],

            // Who is asked for it: everyone, or only the customers picked.
            'audience' => ['required', Rule::in(['all', 'selected'])],
            'customer_ids' => ['nullable', 'required_if:audience,selected', 'array'],
            'customer_ids.*' => [
                'integer',
                'distinct',
                // Customers only: a charge on a staff account would never be
                // seen, since staff do not withdraw through the app.
                Rule::exists('role_user', 'user_id')->where(
                    fn ($query) => $query->whereIn(
                        'role_id',
                        Role::query()->where('name', Role::USER)->select('id')
                    )
                ),
            ],
        ];
    }

    /**
     * Whether the charge is collected from every customer.
     */
    public function appliesToAll(): bool
    {
        return $this->validated('audience') === 'all';
    }

    /**
     * The customers to attach the charge to; empty when it applies to all.
     *
     * @return list<int>
     */
    public function customerIds(): array
    {
        return $this->appliesToAll()
            ? []
            : array_values(array_map('intval', $this->validated('customer_ids') ?? []));
    }

    /**
     * Whether the QR image has to be supplied. Required when creating, since a
     * charge with no QR is one the customer cannot pay; optional on update,
     * where leaving the field empty keeps the existing image.
     */
    protected function imageRule(): string
    {
        return 'required';
    }

    /**
     * The charge amount in paise, or null when this is a percentage charge.
     */
    public function paise(): ?int
    {
        $amount = $this->validated('amount');

        return $this->validated('type') === ChargeType::Fixed->value && $amount !== null
            ? Money::toPaise($amount)
            : null;
    }

    /**
     * The attributes to write to the model, with the rupee field already
     * converted and the unused half of the fixed/percent pair cleared out.
     *
     * @return array<string, mixed>
     */
    public function chargeAttributes(): array
    {
        $isPercent = $this->validated('type') === ChargeType::Percent->value;

        return [
            'title' => $this->validated('title'),
            'description' => $this->validated('description'),
            'instructions' => $this->validated('instructions'),
            'type' => $this->validated('type'),
            'amount_paise' => $this->paise(),
            'percent' => $isPercent ? $this->validated('percent') : null,
            'upi_id' => $this->validated('upi_id'),
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
            'is_active' => $this->boolean('is_active'),
            'applies_to_all' => $this->appliesToAll(),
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
            'amount.required_if' => 'Enter the amount this charge collects.',
            'amount.regex' => 'Enter the amount in rupees, e.g. 99 or 99.50.',
            'percent.required_if' => 'Enter the percentage this charge collects.',
            'image.required' => 'Upload the QR code customers pay this charge into.',
            'image.max' => 'The QR image may not be larger than 4 MB.',
            'customer_ids.required_if' => 'Pick at least one customer, or collect this charge from all customers.',
            'customer_ids.*.exists' => 'One of the selected accounts is not a customer.',
        ];
    }
}
