<?php

namespace App\Http\Controllers\Api;

use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreWithdrawalRequest;
use App\Http\Resources\WalletResource;
use App\Http\Resources\WithdrawalRequestResource;
use App\Models\Wallet;
use App\Models\WithdrawalRequest;
use App\Services\WalletService;
use App\Services\WithdrawalChargeService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class WithdrawalController extends Controller
{
    public function __construct(
        protected WalletService $wallets,
        protected WithdrawalChargeService $charges,
    ) {}

    /**
     * The customer's own payout requests.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return WithdrawalRequestResource::collection(
            $request->user()->withdrawalRequests()->with('chargePayments')->paginate(20)
        );
    }

    /**
     * Request a payout.
     *
     * The money is put on hold immediately, so two withdrawal forms submitted
     * back to back cannot both draw on the same balance — the second one finds
     * the funds already spoken for and is refused.
     *
     * The charges the customer worked through on the way here are already
     * recorded; all that happens now is that they are tied to this request.
     * StoreWithdrawalRequest has refused the form if any of them is missing.
     */
    public function store(StoreWithdrawalRequest $request): JsonResponse
    {
        $user = $request->user();
        $paise = $request->paise();

        $withdrawal = DB::transaction(function () use ($request, $user, $paise) {
            /** @var Wallet $wallet */
            $wallet = Wallet::whereKey($user->ensureWallet()->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $withdrawal = new WithdrawalRequest($request->safe()->only([
                'name', 'email', 'mobile_number', 'upi_id',
            ]));

            $withdrawal->amount_paise = $paise;

            $withdrawal->user()->associate($user);
            $withdrawal->save();

            // Claimed under the same transaction as the hold, so a payment can
            // never end up on two withdrawals if the form is submitted twice.
            $chargeTotal = $this->charges->attach(
                $request->claimablePayments()->modelKeys(),
                $withdrawal
            );

            $withdrawal->forceFill(['charge_total_paise' => $chargeTotal])->save();

            // Throws if the balance moved between validation and here.
            $this->wallets->hold(
                $wallet,
                $paise,
                TransactionType::WithdrawalLock,
                $withdrawal,
                null,
                "To {$withdrawal->upi_id}"
            );

            return $withdrawal;
        });

        return response()->json([
            'data' => new WithdrawalRequestResource($withdrawal->load('chargePayments')),
            'wallet' => new WalletResource($user->ensureWallet()->refresh()),
            'message' => sprintf(
                '%s is on hold and waiting for approval. It will be sent to %s.',
                Money::format($paise),
                $withdrawal->upi_id
            ),
        ], 201);
    }
}
