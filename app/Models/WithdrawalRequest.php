<?php

namespace App\Models;

use App\Enums\WithdrawalStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A payout request. The amount is held from submission onwards, so a customer
 * cannot queue two withdrawals against the same rupees.
 */
class WithdrawalRequest extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'amount_paise',
        'name',
        'email',
        'mobile_number',
        'upi_id',
    ];

    /**
     * Set here as well as on the column so a just-submitted request can be
     * serialised into the response without reloading it.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'charge_total_paise' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WithdrawalStatus::class,
            'amount_paise' => 'integer',
            'charge_total_paise' => 'integer',
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * The customer being paid.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The charges the customer paid before this request was accepted, in the
     * order the popups were shown.
     *
     * @return HasMany<WithdrawalChargePayment, $this>
     */
    public function chargePayments(): HasMany
    {
        return $this->hasMany(WithdrawalChargePayment::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * The admin who approved it.
     *
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * The admin who marked it paid.
     *
     * @return BelongsTo<User, $this>
     */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    /**
     * Limit the query to requests that still hold funds.
     *
     * @param  Builder<WithdrawalRequest>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [WithdrawalStatus::Pending, WithdrawalStatus::Approved]);
    }

    /**
     * The requested amount, formatted for display.
     */
    public function amount(): string
    {
        return Money::format($this->amount_paise);
    }

    /**
     * What the customer paid in charges alongside it, formatted for display.
     * Not deducted from the payout — the charges go to their own QRs.
     */
    public function chargeTotal(): string
    {
        return Money::format($this->charge_total_paise);
    }
}
