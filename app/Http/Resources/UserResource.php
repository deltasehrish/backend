<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The shape of a user as the React frontend sees it.
 *
 * @mixin \App\Models\User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->loadMissing('roles.permissions');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'mobile_number' => $this->mobile_number,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'has_security_question' => $this->hasSecurityQuestion(),
            'created_at' => $this->created_at?->toIso8601String(),

            'roles' => $this->roles->map(fn ($role) => [
                'id' => $role->id,
                'name' => $role->name,
                'label' => $role->label,
            ])->values(),

            // Flat list of ability strings, so the frontend can hide UI with a
            // simple `permissions.includes('users.create')` check.
            'permissions' => $this->allPermissions()->pluck('name')->values(),
        ];
    }
}
