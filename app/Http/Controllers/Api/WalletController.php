<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WalletResource;
use App\Http\Resources\WalletTransactionResource;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WalletController extends Controller
{
    /**
     * The signed-in customer's balance.
     */
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'data' => new WalletResource($request->user()->ensureWallet()),
        ]);
    }

    /**
     * The ledger behind that balance, newest first, including wallet movements
     * and any withdrawal charge payments made via external UPI QR.
     */
    public function transactions(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $wallet = $user->ensureWallet();

        // 1. Fetch wallet transactions with source relation eagerly loaded
        $walletTx = $wallet->transactions()->with('source')->latest('id')->get();

        // 2. Fetch withdrawal charge payments
        $chargePayments = $user->withdrawalChargePayments()->latest('id')->get();

        // 3. Combine both
        $items = collect();

        foreach ($walletTx as $tx) {
            $items->push($tx);
        }

        foreach ($chargePayments as $cp) {
            $desc = filled($cp->reference) ? "Ref {$cp->reference}" : ($cp->admin_note ?: 'Paid for withdrawal');
            if ($cp->status === \App\Enums\ChargePaymentStatus::Rejected) {
                $desc = $cp->admin_note ?: 'Payment rejected';
            } elseif ($cp->status === \App\Enums\ChargePaymentStatus::Verified) {
                $desc = filled($cp->reference) ? "Ref {$cp->reference} (Verified)" : 'Verified';
            }

            $items->push([
                'id' => 'cp_' . $cp->id,
                'type' => 'withdrawal_charge',
                'type_label' => $cp->title ? "Withdrawal fee: {$cp->title}" : 'Withdrawal fee',
                'title' => $cp->title,
                'amount_paise' => -$cp->amount_paise,
                'amount' => Money::format($cp->amount_paise),
                'locked_delta_paise' => 0,
                'balance_after_paise' => null,
                'balance_after' => '—',
                'description' => $desc,
                'created_at' => $cp->created_at?->toIso8601String(),
                '_sort_timestamp' => $cp->created_at?->timestamp ?? 0,
            ]);
        }

        // Sort combined list newest first
        $sorted = $items->sortByDesc(function ($item) {
            if ($item instanceof \App\Models\WalletTransaction) {
                return $item->created_at?->timestamp ?? 0;
            }
            return $item['_sort_timestamp'] ?? 0;
        })->values();

        // Paginate
        $perPage = min((int) $request->integer('per_page', 20), 100);
        $page = max((int) $request->integer('page', 1), 1);
        $total = $sorted->count();
        $slice = $sorted->slice(($page - 1) * $perPage, $perPage)->values();

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $slice,
            $total,
            $perPage,
            $page,
            [
                'path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath(),
                'query' => $request->query(),
            ]
        );

        return WalletTransactionResource::collection($paginator);
    }
}
