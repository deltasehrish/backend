<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TradingStatus;
use App\Enums\TransactionType;
use App\Http\Controllers\Concerns\ClaimsStatusTransition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CompleteTradingRequest;
use App\Http\Requests\Admin\ReviewNoteRequest;
use App\Models\TradingRequest;
use App\Services\WalletService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TradingRequestController extends Controller
{
    use ClaimsStatusTransition;

    public function __construct(protected WalletService $wallets) {}

    /**
     * The trading desk's queue.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status', TradingStatus::Pending->value);
        $search = trim((string) $request->query('search', ''));

        $trades = TradingRequest::query()
            ->with('user')
            ->when(TradingStatus::tryFrom((string) $status), fn ($query, $case) => $query->where('status', $case))
            ->when($search !== '', fn ($query) => $query->whereHas(
                'user',
                fn ($query) => $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('mobile_number', 'like', "%{$search}%")
            ))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('trading.index', [
            'trades' => $trades,
            'status' => $status,
            'search' => $search,
            'pendingCount' => TradingRequest::where('status', TradingStatus::Pending)->count(),
            'runningCount' => TradingRequest::where('status', TradingStatus::Running)->count(),
        ]);
    }

    /**
     * A single run.
     */
    public function show(TradingRequest $tradingRequest): View
    {
        $tradingRequest->load(['user', 'starter', 'completer']);

        return view('trading.show', [
            'trade' => $tradingRequest,
            'wallet' => $tradingRequest->user->ensureWallet(),
        ]);
    }

    /**
     * Put the run on the desk. The funds are already held, so nothing moves —
     * this only records that trading has actually begun.
     */
    public function start(Request $request, TradingRequest $tradingRequest): RedirectResponse
    {
        $this->claim(
            TradingRequest::whereKey($tradingRequest->getKey()),
            TradingStatus::Pending,
            [
                'status' => TradingStatus::Running,
                'started_by' => $request->user()->getKey(),
                'started_at' => now(),
            ],
            'This trading run is no longer waiting to be started.'
        );

        return redirect()->route('trading.show', $tradingRequest)
            ->with('status', 'Trading has started. Settle it here when the run is finished.');
    }

    /**
     * Settle the run: release the stake and pay the profit into the wallet.
     */
    public function complete(CompleteTradingRequest $request, TradingRequest $tradingRequest): RedirectResponse
    {
        $profit = $request->paise();

        DB::transaction(function () use ($request, $tradingRequest, $profit) {
            // Only a run that is actually running can settle, and only once.
            $this->claim(
                TradingRequest::whereKey($tradingRequest->getKey()),
                TradingStatus::Running,
                [
                    'status' => TradingStatus::Completed,
                    'profit_paise' => $profit,
                    'admin_note' => $request->validated('admin_note'),
                    'completed_by' => $request->user()->getKey(),
                    'completed_at' => now(),
                ],
                'This trading run has already been settled by someone else.'
            );

            // Stake stops being held and the profit lands, in one movement, so
            // the customer never sees a moment where the money is missing.
            $this->wallets->settleTrade(
                $tradingRequest->user->ensureWallet(),
                $tradingRequest->amount_paise,
                $profit,
                $tradingRequest,
                $request->user(),
                "Trading run settled"
            );
        });

        return redirect()->route('trading.index')
            ->with('status', sprintf(
                '%s returned %s to %s\'s wallet.',
                Money::format($tradingRequest->amount_paise),
                Money::format($tradingRequest->amount_paise + $profit),
                $tradingRequest->user->name
            ));
    }

    /**
     * Decline a run before it starts, handing the stake back untouched.
     */
    public function reject(ReviewNoteRequest $request, TradingRequest $tradingRequest): RedirectResponse
    {
        DB::transaction(function () use ($request, $tradingRequest) {
            // Only a run that has not started yet: once it is running the money
            // is in play and it has to be settled instead.
            $this->claim(
                TradingRequest::whereKey($tradingRequest->getKey()),
                TradingStatus::Pending,
                [
                    'status' => TradingStatus::Rejected,
                    'admin_note' => $request->validated('admin_note'),
                    'completed_by' => $request->user()->getKey(),
                    'completed_at' => now(),
                ],
                'This trading run has already started or been handled.'
            );

            $this->wallets->release(
                $tradingRequest->user->ensureWallet(),
                $tradingRequest->amount_paise,
                TransactionType::TradeRelease,
                $tradingRequest,
                $request->user(),
                $request->validated('admin_note') ?: "Trading run declined"
            );
        });

        return redirect()->route('trading.index')
            ->with('status', 'The trading request was declined and the funds are spendable again.');
    }
}
