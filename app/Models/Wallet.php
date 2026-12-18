<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A customer's money. Balances are only ever changed through WalletService,
 * which takes a row lock first — nothing else should write these columns.
 */
class Wallet extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
    ];

    /**
     * Starting values, set here as well as on the columns so a wallet created
     * this request reads as zero rather than null before it is refreshed.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'balance_paise' => 0,
        'locked_paise' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'balance_paise' => 'integer',
            'locked_paise' => 'integer',
        ];
    }

    /**
     * The owner of this wallet.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The ledger, newest first.
     *
     * @return HasMany<WalletTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class)->latest('id');
    }

    /**
     * What the customer can actually spend: the balance minus anything held
     * for a running trade or a pending payout.
     */
    public function availablePaise(): int
    {
        return $this->balance_paise - $this->locked_paise;
    }
}
