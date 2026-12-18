<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One employee's attendance for one day: when they checked in, and when (if
 * yet) they checked out.
 *
 * work_date is left uncast on purpose. It is a plain "Y-m-d" string in the
 * attendance timezone; casting it would turn it into a UTC midnight timestamp
 * and break exact-date lookups on SQLite.
 */
class EmployeeAttendance extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
        ];
    }

    /**
     * The timezone attendance days and times are kept in.
     */
    public static function timezone(): string
    {
        return config('app.attendance_timezone');
    }

    /**
     * Today's date in the attendance timezone, as stored in work_date.
     */
    public static function today(): string
    {
        return now(self::timezone())->toDateString();
    }

    /**
     * The employee this row belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Whether the employee has checked out for the day.
     */
    public function isCheckedOut(): bool
    {
        return $this->check_out_at !== null;
    }

    /**
     * Minutes between check-in and check-out, or null while still checked in.
     */
    public function workedMinutes(): ?int
    {
        if (! $this->isCheckedOut()) {
            return null;
        }

        return (int) $this->check_in_at->diffInMinutes($this->check_out_at);
    }

    /**
     * The work date as a date, for display.
     */
    public function workDate(): Carbon
    {
        return Carbon::parse($this->work_date, self::timezone());
    }
}
