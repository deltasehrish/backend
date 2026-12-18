<?php

namespace App\Models;

use App\Enums\TradingStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One AI trading run. Created when the customer commits their whole spendable
 * balance; closed when an admin settles it with a profit or loss figure.
 */
class TradingRequest extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'amount_paise',
    ];

    /**
     * Set here as well as on the column so a just-started run can be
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
            'status' => TradingStatus::class,
            'amount_paise' => 'integer',
            'profit_paise' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * The customer whose funds are in play.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The admin who moved it to "running".
     *
     * @return BelongsTo<User, $this>
     */
    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    /**
     * The admin who settled it.
     *
     * @return BelongsTo<User, $this>
     */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /**
     * Limit the query to runs that still hold funds.
     *
     * @param  Builder<TradingRequest>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [TradingStatus::Pending, TradingStatus::Running]);
    }

    /**
     * The staked amount, formatted for display.
     */
    public function amount(): string
    {
        return Money::format($this->amount_paise);
    }

    /**
     * Stake plus profit — what landed back in the wallet on settlement.
     */
    public function returnedPaise(): ?int
    {
        return $this->profit_paise === null ? null : $this->amount_paise + $this->profit_paise;
    }
}
