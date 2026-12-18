<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\DepositRequest
 */
class DepositRequestResource extends JsonResource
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
            // Drives the buffering indicator on this row.
            'is_pending' => $this->status->isPending(),

            'amount_paise' => $this->amount_paise,
            'amount' => Money::format($this->amount_paise),

            // Null until an admin has verified it.
            'credited_paise' => $this->credited_paise,
            'credited' => $this->credited(),

            'reference' => $this->reference,
            'payer_name' => $this->payer_name,
            'payer_upi_id' => $this->payer_upi_id,
            'paid_at' => $this->paid_at?->toIso8601String(),

            // The reason shown to the customer when a deposit is turned down.
            'admin_note' => $this->admin_note,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),

            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
