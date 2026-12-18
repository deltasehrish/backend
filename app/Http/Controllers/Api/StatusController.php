<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DepositRequestResource;
use App\Http\Resources\TradingRequestResource;
use App\Http\Resources\WalletResource;
use App\Http\Resources\WithdrawalRequestResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatusController extends Controller
{
    /**
     * Everything the app needs to decide what to show as "waiting on us".
     *
     * Deliberately one endpoint: each of the three flows ends in a manual admin
     * step, so the app has to poll something. Polling four endpoints to render
     * one spinner would quadruple the traffic for no extra information.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $wallet = $user->ensureWallet();

        $deposits = $user->depositRequests()->pending()->get();
        $trade = $user->tradingRequests()->open()->first();
        $withdrawals = $user->withdrawalRequests()->open()->get();

        return response()->json([
            'data' => [
                'wallet' => new WalletResource($wallet),

                // Paid, not yet verified by an admin.
                'pending_deposits' => DepositRequestResource::collection($deposits),

                // At most one: funds stay committed until the desk settles it.
                'active_trade' => $trade === null ? null : new TradingRequestResource($trade),

                // Approved-but-unpaid counts as open; the money is still held.
                'pending_withdrawals' => WithdrawalRequestResource::collection($withdrawals),

                // Whether to show the global buffering state at all.
                'is_waiting' => $deposits->isNotEmpty() || $trade !== null || $withdrawals->isNotEmpty(),

                // A customer may only have one run in play at a time, and only
                // if there is at least ₹499 to commit.
                'can_start_trading' => $trade === null && $wallet->availablePaise() >= 49900,

                // Dynamic site settings (e.g. WhatsApp number).
                'settings' => \App\Models\Setting::getPublicSettings(),
            ],
        ]);
    }
}
