<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Wallet
 */
class WalletResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * Paise are the number to do arithmetic on; the formatted strings exist so
     * the frontend never has to reimplement Indian digit grouping.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'balance_paise' => $this->balance_paise,
            'balance' => Money::format($this->balance_paise),

            // Held for a running trade or a pending payout.
            'locked_paise' => $this->locked_paise,
            'locked' => Money::format($this->locked_paise),

            // What the customer can actually commit or withdraw.
            'available_paise' => $this->availablePaise(),
            'available' => Money::format($this->availablePaise()),
        ];
    }
}
