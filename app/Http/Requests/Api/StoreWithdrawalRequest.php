<?php

namespace App\Http\Requests\Api;

use App\Models\WithdrawalCharge;
use App\Models\WithdrawalChargePayment;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreWithdrawalRequest extends FormRequest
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
                        $fail('Enter the amount you want to withdraw.');
                    }

                    // A friendly message here; the wallet re-checks the balance
                    // under a row lock when the hold is placed, which is what
                    // actually guarantees it.
                    $available = $this->user()->ensureWallet()->availablePaise();

                    if ($paise > $available) {
                        $fail(sprintf('You can withdraw up to %s right now.', Money::format(max($available, 0))));
                    }
                },
            ],

            // Collected on the form rather than read from the profile: the
            // payout goes to what was approved, not to whatever the account
            // says a week later.
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'mobile_number' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+?[0-9][0-9\s\-]{8,18}[0-9]$/',
            ],
            'upi_id' => [
                'required',
                'string',
                'max:255',
                // handle@bank — checked loosely, since UPI handles vary by PSP.
                'regex:/^[a-zA-Z0-9._\-]{2,64}@[a-zA-Z][a-zA-Z0-9.\-]{1,63}$/',
            ],

            // The charge payments made during the popup walk, in the order the
            // app collected them. Left out entirely when no charges are
            // published, which is the case the check below lets through.
            'charge_payment_ids' => ['nullable', 'array'],
            'charge_payment_ids.*' => ['integer'],
        ];
    }

    /**
     * Refuse the payout unless every charge published for this customer has
     * actually been paid.
     *
     * Checked here rather than in the controller so the customer gets it back
     * as a field error alongside anything else the form got wrong, and so the
     * wallet hold is never placed for a request that was going to be refused.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                // The amount drives percentage charges, so there is nothing
                // meaningful to check until it is known to be valid.
                if ($validator->errors()->hasAny(['amount', 'charge_payment_ids'])) {
                    return;
                }

                $charges = WithdrawalCharge::sequence($this->user());

                if ($charges->isEmpty()) {
                    return;
                }

                $payments = $this->claimablePayments();

                $paidChargeIds = $payments->pluck('withdrawal_charge_id')->filter()->all();

                $unpaid = $charges->reject(
                    fn (WithdrawalCharge $charge) => in_array($charge->getKey(), $paidChargeIds, true)
                );

                if ($unpaid->isNotEmpty()) {
                    $validator->errors()->add('charge_payment_ids', sprintf(
                        'Pay the %s before submitting this withdrawal.',
                        $unpaid->pluck('title')->join(', ', ' and ')
                    ));

                    return;
                }

                // Percentage charges were worked out against the amount shown
                // in the popup. If the customer went back and changed it, what
                // they paid no longer matches what they owe.
                if ($payments->contains(fn ($payment) => $payment->withdrawal_amount_paise !== $this->paise())) {
                    $validator->errors()->add(
                        'amount',
                        'The charges were paid against a different amount. Start the withdrawal again.'
                    );
                }
            },
        ];
    }

    /**
     * The customer's own charge payments named by this request that are not
     * already spent on an earlier withdrawal.
     *
     * Scoping by user and by "unattached" is what stops one customer claiming
     * another's payment, or reusing their own twice.
     *
     * @return Collection<int, WithdrawalChargePayment>
     */
    public function claimablePayments(): Collection
    {
        $ids = array_map('intval', (array) $this->input('charge_payment_ids', []));

        if ($ids === []) {
            return new Collection;
        }

        return WithdrawalChargePayment::query()
            ->whereIn('id', $ids)
            ->where('user_id', $this->user()->getKey())
            ->unattached()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * The requested amount in paise.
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
            'mobile_number.regex' => 'The mobile number must be 10 to 20 digits and may include a leading + sign.',
            'upi_id.regex' => 'Enter a UPI ID in the form name@bank.',
        ];
    }
}
