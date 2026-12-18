<?php

namespace App\Models;

use App\Enums\ChargeType;
use App\Support\Money;
use App\Support\Uploads;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One charge collected before a payout — "GST", "Platform fee" — with the QR
 * it is paid into.
 *
 * The active charges form the sequence of popups the customer is walked
 * through when they ask to withdraw: one popup per charge, in sort_order.
 * A charge is collected either from every customer (applies_to_all) or only
 * from the customers attached to it, so two customers can see different
 * sequences. Editing a charge never rewrites history, because every payment
 * keeps its own snapshot of what was quoted.
 */
class WithdrawalCharge extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'description',
        'instructions',
        'type',
        'amount_paise',
        'percent',
        'upi_id',
        'sort_order',
        'is_active',
        'applies_to_all',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'type' => 'fixed',
        'sort_order' => 0,
        'is_active' => true,
        'applies_to_all' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ChargeType::class,
            'amount_paise' => 'integer',
            'percent' => 'decimal:2',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'applies_to_all' => 'boolean',
        ];
    }

    /**
     * The customers this charge is collected from when it is not collected
     * from everyone. Ignored while applies_to_all is on.
     *
     * @return BelongsToMany<User, $this>
     */
    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'withdrawal_charge_user');
    }

    /**
     * The admin who created it.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Payments customers have made against this charge.
     *
     * @return HasMany<WithdrawalChargePayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(WithdrawalChargePayment::class);
    }

    /**
     * Limit the query to charges customers are currently asked for.
     *
     * @param  Builder<WithdrawalCharge>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Charges in the order the popups are shown.
     *
     * @param  Builder<WithdrawalCharge>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Limit the query to charges collected from the given customer: everything
     * collected from all customers, plus whatever is attached to them alone.
     * With no customer, only the charges every customer pays.
     *
     * @param  Builder<WithdrawalCharge>  $query
     */
    public function scopeFor(Builder $query, ?User $user): void
    {
        $query->where(function (Builder $query) use ($user) {
            $query->where('applies_to_all', true);

            if ($user !== null) {
                $query->orWhereHas('customers', fn (Builder $query) => $query->whereKey($user->getKey()));
            }
        });
    }

    /**
     * Leave out the charges the given customer has already been given: paid
     * and verified by an admin. A payment still pending or rejected does not
     * count, so that charge is asked for again.
     *
     * @param  Builder<WithdrawalCharge>  $query
     */
    public function scopeNotAlreadyPaidBy(Builder $query, User $user): void
    {
        $query->whereDoesntHave('payments', fn (Builder $query) => $query->settledBy($user));
    }

    /**
     * The sequence of popups the given customer is walked through, in order.
     * Empty when nothing is published for them, in which case the payout form
     * is submitted straight away.
     *
     * The customer is required rather than defaulted: a null here means "only
     * what every customer pays", which is right for the admin's preview and
     * wrong anywhere a real customer is withdrawing.
     *
     * @return Collection<int, WithdrawalCharge>
     */
    public static function sequence(?User $user): Collection
    {
        return static::query()
            ->active()
            ->for($user)
            ->when($user !== null, fn (Builder $query) => $query->notAlreadyPaidBy($user))
            ->ordered()
            ->get();
    }

    /**
     * Whether the given customer has already been given this charge — paid
     * and verified by an admin.
     */
    public function alreadyPaidBy(User $user): bool
    {
        return $this->payments()->settledBy($user)->exists();
    }

    /**
     * Whether this charge is collected from the given customer.
     */
    public function appliesTo(User $user): bool
    {
        return $this->applies_to_all
            || $this->customers()->whereKey($user->getKey())->exists();
    }

    /**
     * What this charge costs against the given withdrawal.
     *
     * Percentages round to the nearest paisa, so a charge can never ask for a
     * fraction the customer has no way to pay.
     */
    public function chargeFor(int $withdrawalPaise): int
    {
        return match ($this->type) {
            ChargeType::Fixed => (int) ($this->amount_paise ?? 0),
            ChargeType::Percent => (int) round($withdrawalPaise * (float) $this->percent / 100),
        };
    }

    /**
     * How the rule reads on its own, e.g. "₹49.00" or "18% of the withdrawal".
     */
    public function rule(): string
    {
        return match ($this->type) {
            ChargeType::Fixed => Money::format((int) ($this->amount_paise ?? 0)),
            ChargeType::Percent => $this->percentLabel().'% of the withdrawal',
        };
    }

    /**
     * The percentage without trailing zeros, e.g. "18" rather than "18.00".
     */
    public function percentLabel(): string
    {
        return rtrim(rtrim((string) $this->percent, '0'), '.');
    }

    /**
     * A URL the frontend can render the QR from. On the local "public" disk
     * this needs `php artisan storage:link`; on Cloudinary it is the delivery
     * URL.
     */
    public function qrUrl(): ?string
    {
        return Uploads::url($this->qr_path);
    }
}
