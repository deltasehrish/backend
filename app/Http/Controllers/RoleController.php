<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class RoleController extends Controller
{
    /**
     * Show every role with its permissions and how many users hold it.
     */
    public function index(): View
    {
        $this->authorize(Permission::ROLES_VIEW);

        return view('roles.index', [
            'roles' => Role::with('permissions')->withCount('users')->orderBy('id')->get(),
            'permissionCount' => Permission::count(),
        ]);
    }

    /**
     * Show the form for creating a role.
     */
    public function create(): View
    {
        $this->authorize(Permission::ROLES_MANAGE);

        return view('roles.create', [
            'role' => new Role(),
            'groupedPermissions' => $this->groupedPermissions(),
            'selectedPermissions' => [],
        ]);
    }

    /**
     * Store a new role.
     */
    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $this->authorize(Permission::ROLES_MANAGE);

        $data = $request->validated();
        $permissions = Arr::pull($data, 'permissions', []);

        $role = Role::create($data);

        $role->permissions()->sync($permissions);

        return redirect()->route('roles.index')
            ->with('status', "Role {$role->label} was created.");
    }

    /**
     * Show the form for editing a role's permissions.
     */
    public function edit(Role $role): View
    {
        $this->authorize(Permission::ROLES_MANAGE);

        return view('roles.edit', [
            'role' => $role,
            'groupedPermissions' => $this->groupedPermissions(),
            'selectedPermissions' => $role->permissions->pluck('id')->all(),
        ]);
    }

    /**
     * Update a role and the permissions it grants.
     */
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $this->authorize(Permission::ROLES_MANAGE);

        $data = $request->validated();
        $permissions = Arr::pull($data, 'permissions', []);

        // 'name' is the machine key used by the middleware and seeders, so it
        // stays fixed once created; only the label and description are editable.
        $role->update(Arr::only($data, ['label', 'description']));

        $role->permissions()->sync($permissions);

        return redirect()->route('roles.index')
            ->with('status', "Permissions for {$role->label} were updated.");
    }

    /**
     * Delete a role.
     */
    public function destroy(Role $role): RedirectResponse
    {
        $this->authorize(Permission::ROLES_MANAGE);

        if ($role->isAdminRole()) {
            return redirect()->route('roles.index')
                ->with('error', 'The Administrator role cannot be deleted.');
        }

        if ($role->users()->exists()) {
            return redirect()->route('roles.index')
                ->with('error', "Reassign the users holding {$role->label} before deleting it.");
        }

        $label = $role->label;

        $role->delete();

        return redirect()->route('roles.index')
            ->with('status', "Role {$label} was deleted.");
    }

    /**
     * Permissions arranged by the screen they belong to, for the checkbox grid.
     *
     * @return \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, Permission>>
     */
    protected function groupedPermissions(): \Illuminate\Support\Collection
    {
        return Permission::orderBy('id')->get()->groupBy('group');
    }
}
