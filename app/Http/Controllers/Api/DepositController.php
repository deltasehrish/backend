<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDepositRequest;
use App\Http\Resources\DepositRequestResource;
use App\Models\DepositRequest;
use App\Models\PaymentQrCode;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DepositController extends Controller
{
    /**
     * The customer's own pay-in submissions.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return DepositRequestResource::collection(
            $request->user()->depositRequests()->paginate(20)
        );
    }

    /**
     * Record that the customer says they have paid.
     *
     * Nothing touches the wallet here — the row lands in the admin queue and
     * the app shows a pending state until it is verified.
     */
    public function store(StoreDepositRequest $request): JsonResponse
    {
        $deposit = new DepositRequest($request->safe()->only([
            'reference', 'payer_name', 'payer_upi_id', 'paid_at',
        ]));

        $deposit->amount_paise = $request->paise();
        $deposit->payment_qr_code_id = PaymentQrCode::current()?->getKey();

        if ($request->hasFile('screenshot')) {
            $deposit->screenshot_path = Uploads::store($request->file('screenshot'), 'deposit-proof');
        }

        $deposit->user()->associate($request->user());
        $deposit->save();

        return response()->json([
            'data' => new DepositRequestResource($deposit),
            'message' => 'Payment submitted. We will verify it and top up your wallet shortly.',
        ], 201);
    }
}
