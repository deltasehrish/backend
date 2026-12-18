<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    /**
     * Ability names used by policies, routes and Blade @can directives.
     * Every one of these is also a row in the permissions table.
     */
    public const USERS_VIEW = 'users.view';

    public const USERS_CREATE = 'users.create';

    public const USERS_UPDATE = 'users.update';

    public const USERS_DELETE = 'users.delete';

    public const ROLES_VIEW = 'roles.view';

    public const ROLES_MANAGE = 'roles.manage';

    public const WALLET_VIEW = 'wallet.view';

    public const WALLET_ADJUST = 'wallet.adjust';

    public const PAYMENTS_QR_MANAGE = 'payments.qr.manage';

    public const DEPOSITS_VIEW = 'deposits.view';

    public const DEPOSITS_REVIEW = 'deposits.review';

    public const TRADING_VIEW = 'trading.view';

    public const TRADING_MANAGE = 'trading.manage';

    public const WITHDRAWALS_VIEW = 'withdrawals.view';

    public const WITHDRAWALS_REVIEW = 'withdrawals.review';

    public const WITHDRAWALS_CHARGES_MANAGE = 'withdrawals.charges.manage';

    public const SETTINGS_MANAGE = 'settings.manage';

    public const POPUP_QUESTIONS_MANAGE = 'popup-questions.manage';

    public const EMPLOYEES_VIEW = 'employees.view';

    public const EMPLOYEES_WARNINGS_MANAGE = 'employees.warnings.manage';

    public const EMPLOYEES_INCENTIVES_MANAGE = 'employees.incentives.manage';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'label',
        'group',
        'description',
    ];

    /**
     * The roles granted this permission.
     *
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }
}
