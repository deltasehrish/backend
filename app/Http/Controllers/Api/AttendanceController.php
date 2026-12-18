<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EmployeeAttendanceResource;
use App\Models\EmployeeAttendance;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    /**
     * The employee's attendance history, newest day first.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return EmployeeAttendanceResource::collection(
            $request->user()->attendances()->paginate(30)
        );
    }

    /**
     * Today's attendance and which button the app should offer.
     */
    public function today(Request $request): JsonResponse
    {
        $attendance = $this->todayFor($request->user());

        return response()->json([
            'data' => $attendance ? new EmployeeAttendanceResource($attendance) : null,
            'date' => EmployeeAttendance::today(),
            'can_check_in' => $attendance === null,
            'can_check_out' => $attendance !== null && ! $attendance->isCheckedOut(),
        ]);
    }

    /**
     * Mark the employee present for today.
     *
     * @throws ValidationException
     */
    public function checkIn(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($this->todayFor($user) !== null) {
            throw $this->alreadyCheckedIn();
        }

        $attendance = new EmployeeAttendance;
        $attendance->user()->associate($user);
        $attendance->work_date = EmployeeAttendance::today();
        $attendance->check_in_at = now();

        try {
            $attendance->save();
        } catch (UniqueConstraintViolationException) {
            // A second tap that raced the first past the check above.
            throw $this->alreadyCheckedIn();
        }

        return response()->json([
            'data' => new EmployeeAttendanceResource($attendance),
            'message' => 'Checked in.',
        ], 201);
    }

    /**
     * Close today's attendance.
     *
     * @throws ValidationException
     */
    public function checkOut(Request $request): JsonResponse
    {
        $attendance = $this->todayFor($request->user());

        if ($attendance === null) {
            throw ValidationException::withMessages([
                'attendance' => ['Check in before checking out.'],
            ]);
        }

        // Conditional update, so two check-outs racing each other cannot both
        // win and overwrite the first time.
        $updated = EmployeeAttendance::query()
            ->whereKey($attendance->getKey())
            ->whereNull('check_out_at')
            ->update(['check_out_at' => now(), 'updated_at' => now()]);

        if ($updated === 0) {
            throw ValidationException::withMessages([
                'attendance' => ['You have already checked out today.'],
            ]);
        }

        return response()->json([
            'data' => new EmployeeAttendanceResource($attendance->refresh()),
            'message' => 'Checked out.',
        ]);
    }

    /**
     * The employee's attendance row for today, if they have checked in.
     */
    protected function todayFor(User $user): ?EmployeeAttendance
    {
        return $user->attendances()
            ->where('work_date', EmployeeAttendance::today())
            ->first();
    }

    protected function alreadyCheckedIn(): ValidationException
    {
        return ValidationException::withMessages([
            'attendance' => ['You have already checked in today.'],
        ]);
    }
}
