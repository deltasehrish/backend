<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\PaymentQrCode
 */
class PaymentQrCodeResource extends JsonResource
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
            'label' => $this->label,
            'upi_id' => $this->upi_id,
            // Absolute, so the app can drop it straight into an <img src>.
            'image_url' => $this->url(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
