<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmployeeAttendance;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /**
     * The status filters, keyed by their query-string value.
     */
    public const STATUSES = [
        'present' => 'Checked in',
        'checked_out' => 'Checked out',
        'not_checked_out' => 'Not checked out',
        'absent' => 'No check-in',
    ];

    /**
     * Every employee's attendance for one day, including the employees who
     * never checked in, so the admin sees who is missing as well as who is in.
     */
    public function index(Request $request): View
    {
        $today = EmployeeAttendance::today();
        $date = $this->dateFrom($request, $today);
        $status = (string) $request->string('status');
        $status = array_key_exists($status, self::STATUSES) ? $status : '';
        $search = trim((string) $request->query('search', ''));

        $onDate = fn ($query) => $query->where('work_date', $date);

        $employees = $this->employees()
            ->with(['attendances' => $onDate])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('mobile_number', 'like', "%{$search}%");
                });
            })
            ->when($status === 'present', fn ($query) => $query->whereHas('attendances', $onDate))
            ->when($status === 'absent', fn ($query) => $query->whereDoesntHave('attendances', $onDate))
            ->when($status === 'checked_out', fn ($query) => $query->whereHas(
                'attendances', fn ($query) => $onDate($query)->whereNotNull('check_out_at')
            ))
            ->when($status === 'not_checked_out', fn ($query) => $query->whereHas(
                'attendances', fn ($query) => $onDate($query)->whereNull('check_out_at')
            ))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $all = $this->employees()->count();
        $present = $this->employees()->whereHas('attendances', $onDate)->count();
        $checkedOut = $this->employees()->whereHas(
            'attendances', fn ($query) => $onDate($query)->whereNotNull('check_out_at')
        )->count();

        $day = Carbon::parse($date, EmployeeAttendance::timezone());

        return view('attendance.index', [
            'employees' => $employees,
            'date' => $date,
            'day' => $day,
            'today' => $today,
            'isToday' => $date === $today,
            'previousDate' => $day->copy()->subDay()->toDateString(),
            'nextDate' => $date < $today ? $day->copy()->addDay()->toDateString() : null,
            'status' => $status,
            'search' => $search,
            'statuses' => self::STATUSES,
            'totals' => [
                'all' => $all,
                'present' => $present,
                'checkedOut' => $checkedOut,
                'notCheckedOut' => $present - $checkedOut,
                'absent' => $all - $present,
            ],
        ]);
    }

    /**
     * Every user holding the employee role.
     *
     * @return Builder<User>
     */
    protected function employees(): Builder
    {
        return User::query()->whereHas('roles', fn ($query) => $query->where('name', Role::EMPLOYEE));
    }

    /**
     * The day to show: the ?date= value when it is a real date no later than
     * today, otherwise today.
     */
    protected function dateFrom(Request $request, string $today): string
    {
        $value = (string) $request->query('date', '');

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $today;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value)->toDateString();
        } catch (\Throwable) {
            return $today;
        }

        // createFromFormat rolls 2026-02-31 over into March; refuse it instead.
        if ($date !== $value || $date > $today) {
            return $today;
        }

        return $date;
    }
}
