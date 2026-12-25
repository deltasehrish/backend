<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display a paginated, searchable list of users.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $search = trim((string) $request->query('search', ''));
        $role = trim((string) $request->query('role', ''));

        $users = User::query()
            ->with('roles')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('mobile_number', 'like', "%{$search}%");
                });
            })
            ->when($role !== '', function ($query) use ($role) {
                $query->whereHas('roles', fn ($query) => $query->where('name', $role));
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'search' => $search,
            'role' => $role,
            'roles' => Role::orderBy('id')->get(),
            'totals' => $this->totals(),
        ]);
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create', [
            'user' => new User(),
            'roles' => Role::orderBy('id')->get(),
            'selectedRoles' => [],
        ]);
    }

    /**
     * Store a newly created user.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validated();
        $roles = Arr::pull($data, 'roles', []);
        $securityQuestion = Arr::pull($data, 'security_question');
        $securityAnswer = Arr::pull($data, 'security_answer');

        // 'password' is hashed by the cast on the User model.
        $user = new User($data);

        if (filled($securityQuestion) && filled($securityAnswer)) {
            $user->setSecurityQuestion($securityQuestion, $securityAnswer);
        }

        // Accounts created by an admin are trusted, so mark them verified —
        // otherwise the 'verified' middleware on /dashboard would lock the new
        // user out behind an email they can't receive until mail is configured.
        // Set outside the constructor: 'email_verified_at' is not mass assignable.
        $user->email_verified_at = now();

        $user->save();

        $user->roles()->sync($roles);

        return redirect()->route('users.index')
            ->with('status', "User {$user->name} was created.");
    }

    /**
     * Show the form for editing the given user.
     */
    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('users.edit', [
            'user' => $user,
            'roles' => Role::orderBy('id')->get(),
            'selectedRoles' => $user->roles->pluck('id')->all(),
        ]);
    }

    /**
     * Update the given user.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $request->validated();
        $roles = Arr::pull($data, 'roles', []);
        $securityQuestion = Arr::pull($data, 'security_question');
        $securityAnswer = Arr::pull($data, 'security_answer');

        if (filled($securityQuestion) && filled($securityAnswer)) {
            $user->setSecurityQuestion($securityQuestion, $securityAnswer);
        }

        // An empty password field means "keep the existing password".
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        $user->roles()->sync($roles);

        return redirect()->route('users.index')
            ->with('status', "User {$user->name} was updated.");
    }

    /**
     * Remove the given user.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        // Checked before the policy so self-deletion gets a readable message
        // rather than a bare 403 page.
        if ($request->user()->is($user)) {
            return redirect()->route('users.index')
                ->with('error', 'You cannot delete your own account here. Use your profile page instead.');
        }

        $this->authorize('delete', $user);

        $name = $user->name;

        $user->delete();

        return redirect()->route('users.index')
            ->with('status', "User {$name} was deleted.");
    }

    /**
     * Headline counts shown on the user index.
     *
     * @return array<string, int>
     */
    protected function totals(): array
    {
        return [
            'all' => User::count(),
            'admins' => User::whereHas('roles', fn ($query) => $query->where('name', Role::ADMIN))->count(),
            'managers' => User::whereHas('roles', fn ($query) => $query->where('name', Role::MANAGER))->count(),
        ];
    }
}
