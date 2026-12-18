<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePerformanceWarningRequest;
use App\Models\PerformanceWarning;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class PerformanceWarningController extends Controller
{
    /**
     * Issue a performance warning. An employee can be given any number.
     */
    public function store(StorePerformanceWarningRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->isEmployee(), 404);

        $warning = new PerformanceWarning($request->validated());
        $warning->user()->associate($user);
        $warning->issued_by = $request->user()->getKey();
        $warning->save();

        return redirect()->route('employees.show', $user)
            ->with('status', "A performance warning was issued to {$user->name}.");
    }

    /**
     * Remove a warning, for one issued by mistake.
     */
    public function destroy(User $user, PerformanceWarning $performanceWarning): RedirectResponse
    {
        abort_unless($performanceWarning->user()->is($user), 404);

        $performanceWarning->delete();

        return redirect()->route('employees.show', $user)
            ->with('status', 'The performance warning was removed.');
    }
}
