<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\WithdrawalRequest
 */
class WithdrawalRequestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            // True while the money is still held against this request.
            'is_open' => $this->status->isOpen(),

            'amount_paise' => $this->amount_paise,
            'amount' => Money::format($this->amount_paise),

            // Collected through the charges' own QR codes, so this is a record
            // of what was paid on the side — the payout above is unaffected.
            'charge_total_paise' => $this->charge_total_paise,
            'charge_total' => Money::format($this->charge_total_paise),
            'charges' => WithdrawalChargePaymentResource::collection(
                $this->whenLoaded('chargePayments')
            ),

            'name' => $this->name,
            'email' => $this->email,
            'mobile_number' => $this->mobile_number,
            'upi_id' => $this->upi_id,

            'admin_note' => $this->admin_note,
            'payment_reference' => $this->payment_reference,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
