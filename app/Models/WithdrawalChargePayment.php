<?php

namespace App\Models;

use App\Enums\ChargePaymentStatus;
use App\Support\Money;
use App\Support\Uploads;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's claim that they have paid one withdrawal charge.
 *
 * Written when they close that charge's popup, which is before the payout form
 * is submitted — so it starts life unattached and is linked to the withdrawal
 * once the walk finishes. The charge is snapshotted onto the row: an admin
 * editing the catalogue afterwards must not change what this customer was
 * asked for.
 */
class WithdrawalChargePayment extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'reference',
        'payer_name',
        'payer_upi_id',
        'paid_at',
        'screenshot_path',
    ];

    /**
     * Set here as well as on the column so a just-submitted payment can be
     * serialised into the response without reloading it.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ChargePaymentStatus::class,
            'amount_paise' => 'integer',
            'withdrawal_amount_paise' => 'integer',
            'sort_order' => 'integer',
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * The customer who paid.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The payout this was paid towards, or null while the customer is still
     * working through the popups.
     *
     * @return BelongsTo<WithdrawalRequest, $this>
     */
    public function withdrawalRequest(): BelongsTo
    {
        return $this->belongsTo(WithdrawalRequest::class);
    }

    /**
     * The charge in the catalogue this was paid against, or null if it has
     * since been deleted. Display reads the snapshot columns instead.
     *
     * @return BelongsTo<WithdrawalCharge, $this>
     */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(WithdrawalCharge::class, 'withdrawal_charge_id');
    }

    /**
     * The admin who checked it against the statement.
     *
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Limit the query to payments not yet tied to a payout request — what the
     * customer has paid so far in the walk they are part-way through.
     *
     * @param  Builder<WithdrawalChargePayment>  $query
     */
    public function scopeUnattached(Builder $query): void
    {
        $query->whereNull('withdrawal_request_id');
    }

    /**
     * Limit the query to the given customer's payments an admin has verified
     * against the statement — a charge they have already been given.
     *
     * @param  Builder<WithdrawalChargePayment>  $query
     */
    public function scopeSettledBy(Builder $query, User $user): void
    {
        $query->where('user_id', $user->getKey())
            ->where('status', ChargePaymentStatus::Verified);
    }

    /**
     * Limit the query to payments still waiting on an admin.
     *
     * @param  Builder<WithdrawalChargePayment>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', ChargePaymentStatus::Pending);
    }

    /**
     * The amount charged, formatted for display.
     */
    public function amount(): string
    {
        return Money::format($this->amount_paise);
    }

    /**
     * A URL for the QR the customer was shown, or null if none was recorded.
     */
    public function qrUrl(): ?string
    {
        return Uploads::url($this->qr_path);
    }

    /**
     * A URL for the proof-of-payment screenshot, or null if none was attached.
     */
    public function screenshotUrl(): ?string
    {
        return Uploads::url($this->screenshot_path);
    }
}
