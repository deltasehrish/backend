<?php

namespace App\Http\Requests;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateRoleRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ];
    }

    /**
     * Extra checks that run after the rules above pass.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var Role $role */
                $role = $this->route('role');

                // Keep "Manage roles" on the admin role. Without it, nobody
                // could reach this screen again and the panel would be stuck.
                if (! $role->isAdminRole()) {
                    return;
                }

                $manageId = Permission::where('name', Permission::ROLES_MANAGE)->value('id');

                $submitted = array_map('intval', (array) $this->input('permissions', []));

                if ($manageId !== null && ! in_array((int) $manageId, $submitted, true)) {
                    $validator->errors()->add(
                        'permissions',
                        'The Administrator role must keep the "Manage roles" permission.'
                    );
                }
            },
        ];
    }
}
