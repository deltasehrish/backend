<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\WithdrawalChargePayment
 */
class WithdrawalChargePaymentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * Every field is read off the snapshot rather than the charge relation, so
     * what the app shows is what the customer was actually asked for.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'charge_id' => $this->withdrawal_charge_id,

            'title' => $this->title,
            'rule' => $this->rule,

            'amount_paise' => $this->amount_paise,
            'amount' => Money::format($this->amount_paise),

            'upi_id' => $this->upi_id,

            // What the customer told us on the form — the same set the deposit
            // screen collects.
            'reference' => $this->reference,
            'payer_name' => $this->payer_name,
            'payer_upi_id' => $this->payer_upi_id,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'screenshot_url' => $this->screenshotUrl(),

            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'admin_note' => $this->admin_note,

            'verified_at' => $this->verified_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
