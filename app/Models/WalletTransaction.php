<?php

namespace App\Models;

use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One line of the wallet ledger. Rows are written by WalletService and are
 * never updated or deleted — a correction is a new row, not an edit.
 */
class WalletTransaction extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'type',
        'title',
        'amount_paise',
        'locked_delta_paise',
        'balance_after_paise',
        'locked_after_paise',
        'description',
        'performed_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'amount_paise' => 'integer',
            'locked_delta_paise' => 'integer',
            'balance_after_paise' => 'integer',
            'locked_after_paise' => 'integer',
        ];
    }

    /**
     * The headline shown for this line. An admin-written title wins; a manual
     * adjustment without one (older rows) reads as a plain credit or debit
     * rather than announcing that it was done by hand.
     */
    public function label(): string
    {
        if (filled($this->title)) {
            return $this->title;
        }

        if ($this->type === TransactionType::Adjustment) {
            return $this->amount_paise < 0 ? 'Wallet debit' : 'Wallet credit';
        }

        return $this->type->label();
    }

    /**
     * The wallet this line belongs to.
     *
     * @return BelongsTo<Wallet, $this>
     */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /**
     * The deposit, trading or withdrawal request that caused the movement.
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The admin who performed it, if it was an admin action.
     *
     * @return BelongsTo<User, $this>
     */
    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
