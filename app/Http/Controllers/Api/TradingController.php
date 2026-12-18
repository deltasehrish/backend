<?php

namespace App\Http\Controllers\Api;

use App\Enums\TransactionType;
use App\Exceptions\InsufficientFundsException;
use App\Exceptions\StaleActionException;
use App\Http\Controllers\Controller;
use App\Http\Resources\TradingRequestResource;
use App\Http\Resources\WalletResource;
use App\Models\TradingRequest;
use App\Models\Wallet;
use App\Services\WalletService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class TradingController extends Controller
{
    public function __construct(protected WalletService $wallets) {}

    /**
     * The customer's own trading runs.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return TradingRequestResource::collection(
            $request->user()->tradingRequests()->paginate(20)
        );
    }

    /**
     * Commit a chosen amount (minimum ₹499 up to available balance) to a new trading run.
     */
    public function start(Request $request): JsonResponse
    {
        $user = $request->user();
        $minPaise = 499 * Money::SUBUNITS; // 49900 paise = ₹499.00

        $request->validate([
            'amount' => ['sometimes', 'nullable', 'string', 'regex:/^\d{1,9}(\.\d{1,2})?$/'],
        ], [
            'amount.regex' => 'Enter a valid amount in rupees, e.g. 499 or 1500.50.',
        ]);

        $trade = DB::transaction(function () use ($request, $user, $minPaise) {
            // Take the wallet lock before reading anything. Two taps of the
            // button then serialise here instead of both reading "no open run"
            // and both creating one.
            /** @var Wallet $wallet */
            $wallet = Wallet::whereKey($user->ensureWallet()->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($user->tradingRequests()->open()->exists()) {
                throw new StaleActionException(
                    'A trading run is already in progress. It has to settle before you can start another.'
                );
            }

            $available = $wallet->availablePaise();

            if ($available < $minPaise) {
                throw new InsufficientFundsException(
                    'A minimum balance of ₹499.00 is required to trade. Add money to your wallet first.'
                );
            }

            $requestedPaise = $request->filled('amount')
                ? Money::toPaise($request->input('amount'))
                : $available;

            if ($requestedPaise < $minPaise) {
                throw new InsufficientFundsException(
                    'The minimum amount to trade is ₹499.00.'
                );
            }

            if ($requestedPaise > $available) {
                throw new InsufficientFundsException(
                    sprintf('You can trade up to %s right now.', Money::format($available))
                );
            }

            $trade = new TradingRequest(['amount_paise' => $requestedPaise]);
            $trade->user()->associate($user);
            $trade->save();

            $this->wallets->hold(
                $wallet,
                $requestedPaise,
                TransactionType::TradeLock,
                $trade,
                null,
                "Trading run placed"
            );

            return $trade;
        });

        return response()->json([
            'data' => new TradingRequestResource($trade),
            'wallet' => new WalletResource($user->ensureWallet()->refresh()),
            'message' => sprintf(
                '%s has been committed to AI trading. We will let you know when it settles.',
                Money::format($trade->amount_paise)
            ),
        ], 201);
    }
}
