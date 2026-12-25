<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Support\SecurityQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Set or update the signed-in user's security question and hashed answer.
     */
    public function updateSecurityQuestion(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updateSecurityQuestion', [
            'current_password' => ['required', 'current_password'],
            'security_question' => ['required', 'string', 'max:255', Rule::in(SecurityQuestion::LIST)],
            'security_answer' => ['required', 'string', 'min:2', 'max:255'],
        ]);

        $user = $request->user();
        $user->setSecurityQuestion($validated['security_question'], $validated['security_answer']);
        $user->save();

        return Redirect::route('profile.edit')->with('status', 'security-question-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
