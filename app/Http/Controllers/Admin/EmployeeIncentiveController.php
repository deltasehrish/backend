<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmployeeIncentive;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmployeeIncentiveController extends Controller
{
    /**
     * Add one incentive to the employee's count. There is no limit.
     */
    public function store(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isEmployee(), 404);

        $incentive = new EmployeeIncentive;
        $incentive->user()->associate($user);
        $incentive->issued_by = $request->user()->getKey();
        $incentive->save();

        return redirect()->route('employees.show', $user)
            ->with('status', "An incentive was added for {$user->name}. They now have {$user->incentives()->count()}.");
    }

    /**
     * Take one off the count, for one added by mistake. Removes the most
     * recent, since incentives carry nothing else to choose between them.
     */
    public function destroy(User $user): RedirectResponse
    {
        abort_unless($user->isEmployee(), 404);

        $latest = $user->incentives()->reorder()->latest('id')->first();

        if ($latest === null) {
            return redirect()->route('employees.show', $user)
                ->with('error', "{$user->name} has no incentives to remove.");
        }

        $latest->delete();

        return redirect()->route('employees.show', $user)
            ->with('status', "An incentive was removed from {$user->name}. They now have {$user->incentives()->count()}.");
    }
}
