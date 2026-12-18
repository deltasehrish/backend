<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustWalletRequest;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function __construct(protected WalletService $wallets) {}

    /**
     * One customer's wallet: the balance, the ledger behind it, and anything
     * still outstanding against it.
     */
    public function show(User $user): View
    {
        $wallet = $user->ensureWallet();

        $recentTitles = WalletTransaction::whereNotNull('title')
            ->where('title', '!=', '')
            ->latest('id')
            ->pluck('title')
            ->unique()
            ->take(12)
            ->values();

        $recentReasons = WalletTransaction::where('type', TransactionType::Adjustment)
            ->whereNotNull('description')
            ->where('description', '!=', '')
            ->latest('id')
            ->pluck('description')
            ->unique()
            ->take(12)
            ->values();

        return view('wallets.show', [
            'customer' => $user,
            'wallet' => $wallet,
            'transactions' => $wallet->transactions()->with('performer')->paginate(20),
            'recentTitles' => $recentTitles,
            'recentReasons' => $recentReasons,

            // Context for whoever is about to move money by hand: an open trade
            // or payout explains why part of the balance is untouchable.
            'openTrade' => $user->tradingRequests()->open()->first(),
            'openWithdrawals' => $user->withdrawalRequests()->open()->get(),
            'pendingDeposits' => $user->depositRequests()->pending()->count(),
        ]);
    }

    /**
     * Credit or debit the wallet by hand.
     *
     * This is the escape hatch for corrections and goodwill payments — anything
     * the deposit and trading flows cannot express. It goes through the same
     * service as everything else, so it takes the row lock, respects the
     * invariants, and lands on the ledger with the admin's name against it.
     */
    public function store(AdjustWalletRequest $request, User $user): RedirectResponse
    {
        $wallet = $user->ensureWallet();
        $paise = $request->paise();
        $reason = $request->validated('reason');
        $title = $request->validated('title');
        $admin = $request->user();

        if ($request->isCredit()) {
            $this->wallets->credit($wallet, $paise, TransactionType::Adjustment, null, $admin, $reason, $title);

            $message = sprintf('%s was added to %s\'s wallet.', Money::format($paise), $user->name);
        } else {
            // A debit can only reach spendable balance: WalletService refuses to
            // push the balance below whatever is currently held for a trade or
            // a payout, and that refusal comes back as a flash message.
            $this->wallets->debit($wallet, $paise, TransactionType::Adjustment, null, $admin, $reason, $title);

            $message = sprintf('%s was taken out of %s\'s wallet.', Money::format($paise), $user->name);
        }

        return redirect()->route('wallets.show', $user)->with('status', $message);
    }
}
