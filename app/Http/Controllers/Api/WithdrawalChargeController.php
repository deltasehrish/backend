<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\PayWithdrawalChargeRequest;
use App\Http\Resources\WithdrawalChargePaymentResource;
use App\Models\WithdrawalCharge;
use App\Services\WithdrawalChargeService;
use App\Support\Money;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WithdrawalChargeController extends Controller
{
    public function __construct(protected WithdrawalChargeService $charges) {}

    /**
     * The popups to walk the customer through before a payout is accepted.
     *
     * The app calls this when the customer taps "withdraw" with the amount they
     * typed, then renders `steps` one at a time — each with its own title,
     * amount and QR — posting each to `pay` below as it goes.
     *
     * Answers 200 with an empty list rather than 404 when nothing is published:
     * "there is nothing to collect" is a state the app should skip the popups
     * for, not an error it should retry.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['nullable', 'string', 'regex:/^\d{1,9}(\.\d{1,2})?$/'],
        ], [
            'amount.regex' => 'Enter the amount in rupees, e.g. 2500 or 2500.50.',
        ]);

        $paise = isset($validated['amount']) ? Money::toPaise($validated['amount']) : 0;

        $quote = $this->charges->quote($paise, $request->user());

        return response()->json([
            'data' => $quote['steps'],
            'meta' => [
                'step_count' => $quote['step_count'],
                'total_paise' => $quote['total_paise'],
                'total' => Money::format($quote['total_paise']),

                // What the customer has already paid in this walk, so an app
                // reopened mid-flow can pick up where it left off instead of
                // charging them twice.
                'paid' => WithdrawalChargePaymentResource::collection(
                    $this->charges->unattachedFor($request->user())
                ),
            ],
        ]);
    }

    /**
     * Record that the customer has paid one charge, and let them move on.
     *
     * Written the moment the popup is closed rather than held until the payout
     * form is submitted: the money has genuinely left their account by then, so
     * abandoning the flow halfway must still leave a record an admin can act
     * on.
     */
    public function pay(
        PayWithdrawalChargeRequest $request,
        WithdrawalCharge $withdrawalCharge,
    ): JsonResponse {
        // A charge the admin has stood down is not one the customer can be
        // made to pay, even if their app is still showing an old sequence.
        if (! $withdrawalCharge->is_active) {
            return response()->json([
                'message' => 'That charge is no longer being collected. Start the withdrawal again.',
            ], 422);
        }

        // Likewise one set up for other customers, or taken off this one's
        // list since their app fetched it.
        if (! $withdrawalCharge->appliesTo($request->user())) {
            return response()->json([
                'message' => 'That charge does not apply to your account. Start the withdrawal again.',
            ], 422);
        }

        // And one they already paid and an admin verified, which is no
        // longer in their sequence.
        if ($withdrawalCharge->alreadyPaidBy($request->user())) {
            return response()->json([
                'message' => 'You have already paid this charge. Start the withdrawal again.',
            ], 422);
        }

        $claim = $request->safe()->only(['reference', 'payer_name', 'payer_upi_id', 'paid_at']);

        if ($request->hasFile('screenshot')) {
            $claim['screenshot_path'] = Uploads::store(
                $request->file('screenshot'), 'withdrawal-charge-proof'
            );
        }

        $payment = $this->charges->recordPayment(
            $withdrawalCharge,
            $request->user(),
            $request->withdrawalPaise(),
            $claim,
        );

        return response()->json([
            'data' => new WithdrawalChargePaymentResource($payment),
            'message' => sprintf(
                '%s recorded for %s. It will be verified along with your withdrawal.',
                $payment->amount(),
                $payment->title,
            ),
        ], 201);
    }
}
