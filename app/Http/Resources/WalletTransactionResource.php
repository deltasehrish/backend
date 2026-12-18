<?php

namespace App\Http\Resources;

use App\Enums\TransactionType;
use App\Models\WithdrawalRequest;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\WalletTransaction
 */
class WalletTransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Support custom array records (e.g. withdrawal charge payments)
        if (is_array($this->resource)) {
            unset($this->resource['_sort_timestamp']);
            return $this->resource;
        }

        $description = $this->description;

        // If this is a withdrawal return / release:
        if ($this->type === TransactionType::WithdrawalRelease) {
            // Check if source withdrawal has an admin_note (reason filled from admin side)
            if ($this->source instanceof WithdrawalRequest && filled($this->source->admin_note)) {
                $description = $this->source->admin_note;
            } elseif (empty($description) || str_contains(strtolower((string) $description), 'declined')) {
                $description = 'Declined by admin';
            }
        }

        // Clean any "#<number>" or "Deposit #..." or "Withdrawal #..."
        if ($description) {
            $description = preg_replace('/Deposit\s*#\d+\s*\(ref\s*([^)]*)\)/i', 'Ref $1', $description);
            $description = preg_replace('/Deposit\s*#\d+/i', '', $description);
            $description = preg_replace('/Withdrawal\s*#\d+\s*to\s+/i', 'To ', $description);
            $description = preg_replace('/Withdrawal\s*#\d+\s*paid to\s+/i', 'Paid to ', $description);
            $description = preg_replace('/Withdrawal\s*#\d+\s*declined/i', 'Declined by admin', $description);
            $description = preg_replace('/Trading run\s*#\d+\s*/i', 'Trading run ', $description);
            $description = preg_replace('/#\d+\s*/', '', $description);
            $description = preg_replace('/\(ref\s*\)/i', '', $description);
            $description = trim($description);
            if ($description === 'Ref' || $description === 'Ref:' || $description === '') {
                $description = null;
            }
        }

        $label = $this->label();
        $label = preg_replace('/#\d+\s*/', '', $label);

        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $label,
            'title' => $this->title,

            // Signed: negative is money leaving the wallet.
            'amount_paise' => $this->amount_paise,
            'amount' => Money::format($this->amount_paise),

            'locked_delta_paise' => $this->locked_delta_paise,
            'balance_after_paise' => $this->balance_after_paise,
            'balance_after' => Money::format($this->balance_after_paise),

            'description' => $description,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
