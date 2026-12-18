<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\EmployeeAttendance
 */
class EmployeeAttendanceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            // The calendar day in the attendance timezone, e.g. "2026-10-30".
            'date' => $this->work_date,
            'check_in_at' => $this->check_in_at->toIso8601String(),
            'check_out_at' => $this->check_out_at?->toIso8601String(),
            // Null until the employee checks out.
            'worked_minutes' => $this->workedMinutes(),
            'status' => $this->isCheckedOut() ? 'checked_out' : 'checked_in',
        ];
    }
}
