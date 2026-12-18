<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\TradingRequest
 */
class TradingRequestResource extends JsonResource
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
            // True while the desk still holds the funds.
            'is_open' => $this->status->isOpen(),

            // How much of the customer's money is in play.
            'amount_paise' => $this->amount_paise,
            'amount' => Money::format($this->amount_paise),

            // Signed, and null until the run is settled.
            'profit_paise' => $this->profit_paise,
            'profit' => $this->profit_paise === null ? null : Money::format($this->profit_paise),

            'returned_paise' => $this->returnedPaise(),
            'returned' => $this->returnedPaise() === null ? null : Money::format($this->returnedPaise()),

            'admin_note' => $this->admin_note,
            'started_at' => $this->started_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
