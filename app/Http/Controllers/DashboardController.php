<?php

namespace App\Http\Controllers;

use App\Models\DepositRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\TradingRequest;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WithdrawalRequest;
use App\Support\Money;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the panel's landing page.
     */
    public function __invoke(): View
    {
        $canViewUsers = Gate::allows('viewAny', User::class);
        $canViewDeposits = Gate::allows(Permission::DEPOSITS_VIEW);

        // Cache dashboard counts for 20 seconds to prevent query floods
        $data = \Illuminate\Support\Facades\Cache::remember('admin_dashboard_data_' . auth()->id(), 20, function () use ($canViewUsers, $canViewDeposits) {
            return [
                'stats' => $canViewUsers ? $this->stats() : [],
                'queues' => $this->queues(),
                'money' => $canViewDeposits ? $this->money() : null,
            ];
        });

        return view('dashboard', $data);
    }

    /**
     * The work waiting on an admin, as links straight into each queue.
     *
     * @return list<array<string, mixed>>
     */
    protected function queues(): array
    {
        $queues = [];

        if (Gate::allows(Permission::DEPOSITS_VIEW)) {
            $queues[] = [
                'label' => __('Deposits to verify'),
                'value' => DepositRequest::pending()->count(),
                'hint' => __('Payments customers say they have made.'),
                'href' => route('deposits.index'),
                'tone' => 'bg-amber-50 text-amber-600',
            ];
        }

        if (Gate::allows(Permission::TRADING_VIEW)) {
            $queues[] = [
                'label' => __('Trading runs open'),
                'value' => TradingRequest::open()->count(),
                'hint' => __('Funds committed and waiting to be settled.'),
                'href' => route('trading.index'),
                'tone' => 'bg-indigo-50 text-indigo-600',
            ];
        }

        if (Gate::allows(Permission::WITHDRAWALS_VIEW)) {
            $queues[] = [
                'label' => __('Withdrawals to pay'),
                'value' => WithdrawalRequest::open()->count(),
                'hint' => __('Approved or awaiting approval; money is held.'),
                'href' => route('withdrawals.index'),
                'tone' => 'bg-rose-50 text-rose-600',
            ];
        }

        return $queues;
    }

    /**
     * Customer money held across all wallets.
     *
     * @return array<string, string>
     */
    protected function money(): array
    {
        $totals = Wallet::toBase()->selectRaw('COALESCE(SUM(balance_paise), 0) as balance, COALESCE(SUM(locked_paise), 0) as locked')->first();
        $balance = (int) ($totals->balance ?? 0);
        $locked = (int) ($totals->locked ?? 0);

        return [
            'balance' => Money::format($balance),
            'locked' => Money::format($locked),
            'available' => Money::format($balance - $locked),
        ];
    }

    /**
     * The headline figures rendered as stat cards.
     *
     * @return list<array<string, string|int>>
     */
    protected function stats(): array
    {
        $usersIcon = '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" /></svg>';
        $shieldIcon = '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751A11.959 11.959 0 0112 2.714z" /></svg>';
        $clockIcon = '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>';

        return [
            [
                'label' => __('Total users'),
                'value' => User::count(),
                'hint' => __('Everyone with an account on the panel.'),
                'tone' => 'bg-indigo-50 text-indigo-600',
                'icon' => $usersIcon,
            ],
            [
                'label' => __('Administrators'),
                'value' => User::whereHas('roles', fn ($query) => $query->where('name', Role::ADMIN))->count(),
                'hint' => __('Can create, edit and delete users.'),
                'tone' => 'bg-amber-50 text-amber-600',
                'icon' => $shieldIcon,
            ],
            [
                'label' => __('Added this month'),
                // The month starts by the panel's clock. ->utc() because Eloquent
                // binds a Carbon's wall time as-is, and created_at is UTC.
                'value' => User::where('created_at', '>=', now(config('app.display_timezone'))->startOfMonth()->utc())->count(),
                'hint' => __('New accounts since :date.', ['date' => now(config('app.display_timezone'))->startOfMonth()->format('j M')]),
                'tone' => 'bg-emerald-50 text-emerald-600',
                'icon' => $clockIcon,
            ],
        ];
    }
}
