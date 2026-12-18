<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Thrown when a request has already moved past the status an action expects —
 * a double-clicked Approve button, a stale tab, or two admins working the same
 * queue. The action is refused rather than replayed, which is what stops a
 * wallet being credited twice for one payment.
 */
class StaleActionException extends RuntimeException
{
    /**
     * Render the exception into an HTTP response.
     */
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], 409);
        }

        return back()->with('error', $this->getMessage());
    }
}
