<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use HasFactory;

    /**
     * Machine names of the roles shipped by the seeder. Referencing these
     * instead of raw strings keeps typos out of policies and middleware.
     */
    public const ADMIN = 'admin';

    public const MANAGER = 'manager';

    public const USER = 'user';

    public const EMPLOYEE = 'employee';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'label',
        'description',
    ];

    /**
     * The users holding this role.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * The permissions granted to this role.
     *
     * @return BelongsToMany<Permission, $this>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    /**
     * Whether this role is the built-in administrator role, which the panel
     * protects from being deleted or stripped of its permissions.
     */
    public function isAdminRole(): bool
    {
        return $this->name === self::ADMIN;
    }

    /**
     * Tailwind classes used to render this role as a badge.
     */
    public function badgeClasses(): string
    {
        return match ($this->name) {
            self::ADMIN => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            self::MANAGER => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            self::EMPLOYEE => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            default => 'bg-slate-100 text-slate-700 ring-slate-500/20',
        };
    }
}
