<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Observers\UserObserver;
use App\Services\WalletService;
use App\Support\SecurityQuestion;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

#[ObservedBy(UserObserver::class)]
class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'mobile_number',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'security_answer_hash',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'security_question_updated_at' => 'datetime',
        ];
    }

    /**
     * The identifier stored in the JWT "sub" claim.
     */
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /**
     * Extra claims embedded in the token. Kept small on purpose — roles and
     * permissions are read from the database per request so a change takes
     * effect immediately instead of waiting for the token to expire.
     *
     * @return array<string, mixed>
     */
    public function getJWTCustomClaims(): array
    {
        return [];
    }

    /**
     * The roles assigned to this user.
     *
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /**
     * Determine whether the user holds the given role.
     */
    public function hasRole(string $role): bool
    {
        return $this->hasAnyRole([$role]);
    }

    /**
     * Determine whether the user holds at least one of the given roles.
     *
     * @param  list<string>  $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        // Uses the loaded relation when available so repeated checks in a
        // request (nav, policies, table rows) don't each hit the database.
        return $this->roles->whereIn('name', $roles)->isNotEmpty();
    }

    /**
     * Determine whether the user is an administrator.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN);
    }

    /**
     * Whether the user belongs in the back-office panel. Everyone else is a
     * customer and signs in through the app's API instead.
     */
    public function isStaff(): bool
    {
        return $this->hasAnyRole([Role::ADMIN, Role::MANAGER]);
    }

    /**
     * Whether the user is an employee. Employees sign in through the app's API
     * like customers do, but none of the customer endpoints serve them.
     */
    public function isEmployee(): bool
    {
        return $this->hasRole(Role::EMPLOYEE);
    }

    /**
     * The user's money.
     *
     * @return HasOne<Wallet, $this>
     */
    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    /**
     * The user's wallet, created on the spot if they do not have one yet.
     * Prefer this over the relation anywhere a missing row would be fatal.
     */
    public function ensureWallet(): Wallet
    {
        return app(WalletService::class)->for($this);
    }

    /**
     * The user's pay-in submissions, newest first.
     *
     * @return HasMany<DepositRequest, $this>
     */
    public function depositRequests(): HasMany
    {
        return $this->hasMany(DepositRequest::class)->latest('id');
    }

    /**
     * The user's AI trading runs, newest first.
     *
     * @return HasMany<TradingRequest, $this>
     */
    public function tradingRequests(): HasMany
    {
        return $this->hasMany(TradingRequest::class)->latest('id');
    }

    /**
     * The user's payout requests, newest first.
     *
     * @return HasMany<WithdrawalRequest, $this>
     */
    public function withdrawalRequests(): HasMany
    {
        return $this->hasMany(WithdrawalRequest::class)->latest('id');
    }

    /**
     * The user's payments of withdrawal charges, newest first.
     *
     * @return HasMany<WithdrawalChargePayment, $this>
     */
    public function withdrawalChargePayments(): HasMany
    {
        return $this->hasMany(WithdrawalChargePayment::class)->latest('id');
    }

    /**
     * The employee's attendance, newest day first.
     *
     * @return HasMany<EmployeeAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(EmployeeAttendance::class)->latest('work_date');
    }

    /**
     * The employee's performance warnings, in the order they were issued.
     *
     * @return HasMany<PerformanceWarning, $this>
     */
    public function performanceWarnings(): HasMany
    {
        return $this->hasMany(PerformanceWarning::class)->oldest('id');
    }

    /**
     * The employee's incentives, in the order they were given. Only the count
     * matters; each row records who added it and when.
     *
     * @return HasMany<EmployeeIncentive, $this>
     */
    public function incentives(): HasMany
    {
        return $this->hasMany(EmployeeIncentive::class)->oldest('id');
    }

    /**
     * Determine whether any of the user's roles grant the given permission.
     */
    public function hasPermission(string $permission): bool
    {
        $this->loadMissing('roles.permissions');

        return $this->roles
            ->flatMap
            ->permissions
            ->contains('name', $permission);
    }

    /**
     * Every permission granted to the user, across all their roles.
     *
     * @return \Illuminate\Support\Collection<int, Permission>
     */
    public function allPermissions(): \Illuminate\Support\Collection
    {
        $this->loadMissing('roles.permissions');

        return $this->roles
            ->flatMap
            ->permissions
            ->unique('id')
            ->values();
    }

    /**
     * A short display label for the user's roles, e.g. "Administrator".
     */
    public function roleLabel(): string
    {
        return $this->roles->pluck('label')->join(', ') ?: __('No role');
    }

    /**
     * Initials used by the avatar bubbles in the UI.
     */
    /**
     * Whether the user has configured a security question for password recovery.
     */
    public function hasSecurityQuestion(): bool
    {
        return filled($this->security_question) && filled($this->security_answer_hash);
    }

    /**
     * Set or replace the user's security question and hashed answer.
     */
    public function setSecurityQuestion(string $question, string $answer): void
    {
        $this->forceFill([
            'security_question' => trim($question),
            'security_answer_hash' => SecurityQuestion::hashAnswer($answer),
            'security_question_updated_at' => now(),
        ]);
    }

    /**
     * Verify a plain-text security answer against this user's stored hash.
     */
    public function matchesSecurityAnswer(string $answer): bool
    {
        return SecurityQuestion::matches($answer, $this->security_answer_hash);
    }

    public function initials(): string
    {
        return Str::of($this->name)
            ->trim()
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $part) => Str::upper(Str::substr($part, 0, 1)))
            ->join('') ?: '?';
    }
}
