<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentQrCodeResource;
use App\Models\PaymentQrCode;
use Illuminate\Http\JsonResponse;

class PaymentQrController extends Controller
{
    /**
     * The QR code customers scan to pay in.
     *
     * Answers 200 with a null payload rather than 404 when the admin has not
     * uploaded one yet: "there is no QR right now" is a state the app should
     * render a message for, not an error it should retry.
     */
    public function __invoke(): JsonResponse
    {
        $code = PaymentQrCode::current();

        return response()->json([
            'data' => $code === null ? null : new PaymentQrCodeResource($code),
        ]);
    }
}
