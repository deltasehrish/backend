<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\User;
use App\Support\SecurityQuestion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->route('user')->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($userId),
            ],
            'mobile_number' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+?[0-9][0-9\s\-]{8,18}[0-9]$/',
                Rule::unique(User::class)->ignore($userId),
            ],
            // Leave blank to keep the current password.
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::exists('roles', 'id')],
            'security_question' => ['nullable', 'string', 'max:255', Rule::in(SecurityQuestion::LIST), 'required_with:security_answer'],
            'security_answer' => ['nullable', 'string', 'min:2', 'max:255'],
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
                // Stop an admin from demoting themselves, which would revoke
                // their own access to this screen mid-session and could leave
                // the panel with no administrator at all.
                if (! $this->user()->is($this->route('user'))) {
                    return;
                }

                $adminRoleId = Role::where('name', Role::ADMIN)->value('id');

                $submitted = array_map('intval', (array) $this->input('roles', []));

                if ($adminRoleId !== null && ! in_array((int) $adminRoleId, $submitted, true)) {
                    $validator->errors()->add(
                        'roles',
                        'You cannot remove the Administrator role from your own account.'
                    );
                }
            },
        ];
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mobile_number.regex' => 'The mobile number must be 10 to 20 digits and may include a leading + sign.',
            'roles.required' => 'Select at least one role.',
        ];
    }
}
