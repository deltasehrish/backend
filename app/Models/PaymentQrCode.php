<?php

namespace App\Models;

use App\Support\Uploads;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * The UPI QR image customers scan to pay in. Uploads accumulate; one row is
 * flagged active and that is the one the API hands out.
 */
class PaymentQrCode extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'path',
        'original_name',
        'label',
        'upi_id',
        'uploaded_by',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * The admin who uploaded it.
     *
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Limit the query to the code customers currently see.
     *
     * @param  Builder<PaymentQrCode>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * The one code customers are shown, or null if the admin has not uploaded
     * one yet.
     */
    public static function current(): ?self
    {
        return static::query()->active()->latest('id')->first();
    }

    /**
     * Make this the code customers see, standing every other one down. Both
     * writes happen together so a failure cannot leave zero — or two — active.
     */
    public function activate(): void
    {
        DB::transaction(function () {
            static::query()->where('is_active', true)->update(['is_active' => false]);

            $this->forceFill(['is_active' => true])->save();
        });
    }

    /**
     * A URL the frontend can render directly. On the local "public" disk this
     * needs `php artisan storage:link`; on Cloudinary it is the delivery URL.
     */
    public function url(): string
    {
        return Uploads::url($this->path);
    }
}
