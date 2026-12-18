<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmployeeAttendance;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    /**
     * Every employee, with today's attendance and how many warnings and
     * incentives they hold.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $today = EmployeeAttendance::today();

        $employees = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', Role::EMPLOYEE))
            ->with(['attendances' => fn ($query) => $query->where('work_date', $today)])
            ->withCount(['performanceWarnings', 'incentives'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('mobile_number', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $todayRows = EmployeeAttendance::query()
            ->where('work_date', $today)
            ->whereHas('user.roles', fn ($query) => $query->where('name', Role::EMPLOYEE));

        return view('employees.index', [
            'employees' => $employees,
            'search' => $search,
            'today' => $today,
            'totals' => [
                'all' => User::whereHas('roles', fn ($query) => $query->where('name', Role::EMPLOYEE))->count(),
                'present' => (clone $todayRows)->count(),
                'checkedOut' => (clone $todayRows)->whereNotNull('check_out_at')->count(),
            ],
        ]);
    }

    /**
     * One employee's attendance history and performance warnings.
     */
    public function show(User $user): View
    {
        abort_unless($user->isEmployee(), 404);

        return view('employees.show', [
            'employee' => $user,
            'attendances' => $user->attendances()->paginate(15),
            'warnings' => $user->performanceWarnings()->with('issuer')->get(),
            'incentiveCount' => $user->incentives()->count(),
            'today' => EmployeeAttendance::today(),
        ]);
    }
}
