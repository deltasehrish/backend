<?php

namespace App\Models;

use App\Enums\DepositStatus;
use App\Support\Money;
use App\Support\Uploads;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's claim that they have paid into the UPI QR. Nothing reaches the
 * wallet until an admin verifies it against the bank statement.
 */
class DepositRequest extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'amount_paise',
        'reference',
        'payer_name',
        'payer_upi_id',
        'paid_at',
        'screenshot_path',
        'payment_qr_code_id',
    ];

    /**
     * Set here as well as on the column so a just-submitted request can be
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
            'status' => DepositStatus::class,
            'amount_paise' => 'integer',
            'credited_paise' => 'integer',
            'paid_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * The customer who submitted it.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The admin who approved or rejected it.
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * The QR the customer says they scanned.
     *
     * @return BelongsTo<PaymentQrCode, $this>
     */
    public function paymentQrCode(): BelongsTo
    {
        return $this->belongsTo(PaymentQrCode::class);
    }

    /**
     * Limit the query to submissions still waiting on an admin.
     *
     * @param  Builder<DepositRequest>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', DepositStatus::Pending);
    }

    /**
     * The amount as the customer entered it, formatted for display.
     */
    public function amount(): string
    {
        return Money::format($this->amount_paise);
    }

    /**
     * What actually reached the wallet, formatted for display.
     */
    public function credited(): ?string
    {
        return $this->credited_paise === null ? null : Money::format($this->credited_paise);
    }

    /**
     * A URL for the proof-of-payment screenshot, or null if none was attached.
     */
    public function screenshotUrl(): ?string
    {
        return Uploads::url($this->screenshot_path);
    }
}
