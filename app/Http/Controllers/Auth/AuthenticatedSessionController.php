<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // This form is the back-office door. Customers belong to the app and
        // authenticate against POST /api/auth/login instead, so a non-staff
        // account is signed straight back out rather than being handed a panel
        // session it would only ever get 403s with.
        if (! Auth::guard('web')->user()->isStaff()) {
            Auth::guard('web')->logout();

            throw ValidationException::withMessages([
                'email' => __('This account signs in through the Delta Global app, not the admin panel.'),
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        // The panel is mounted under /admin, so "/" now belongs to the public
        // site. Send a signed-out admin back to the panel's own login screen.
        return redirect()->route('login');
    }
}
