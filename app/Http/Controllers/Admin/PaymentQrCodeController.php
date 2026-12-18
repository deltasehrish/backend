<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePaymentQrCodeRequest;
use App\Models\PaymentQrCode;
use App\Support\Uploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PaymentQrCodeController extends Controller
{
    /**
     * Show the upload form and the codes uploaded so far.
     */
    public function index(): View
    {
        return view('payment-qr.index', [
            'codes' => PaymentQrCode::with('uploader')->latest('id')->paginate(12),
            'active' => PaymentQrCode::current(),
        ]);
    }

    /**
     * Store a newly uploaded QR image.
     */
    public function store(StorePaymentQrCodeRequest $request): RedirectResponse
    {
        try {
            $path = Uploads::store($request->file('image'), 'payment-qr');

            $code = new PaymentQrCode($request->safe()->only(['label', 'upi_id']));
            $code->path = $path;
            $code->original_name = $request->file('image')->getClientOriginalName();
            $code->uploaded_by = $request->user()->getKey();
            $code->save();

            // The first upload has to become the live one, otherwise the app would
            // have a QR library and nothing to show customers.
            if ($request->boolean('activate', true) || PaymentQrCode::current() === null) {
                $code->activate();

                return redirect()->route('payment-qr.index')
                    ->with('status', 'The QR code was uploaded and is now live for customers.');
            }

            return redirect()->route('payment-qr.index')
                ->with('status', 'The QR code was uploaded. Activate it when you want customers to see it.');
        } catch (\Throwable $e) {
            return redirect()->route('payment-qr.index')
                ->with('error', 'Could not upload QR code: '.$e->getMessage());
        }
    }

    /**
     * Make the given code the one customers are shown.
     */
    public function activate(PaymentQrCode $paymentQrCode): RedirectResponse
    {
        $paymentQrCode->activate();

        return redirect()->route('payment-qr.index')
            ->with('status', 'That QR code is now live for customers.');
    }

    /**
     * Delete a code that is not in use.
     */
    public function destroy(PaymentQrCode $paymentQrCode): RedirectResponse
    {
        // Refusing to delete the live code means customers can never arrive at
        // a payment screen with nothing on it.
        if ($paymentQrCode->is_active) {
            return redirect()->route('payment-qr.index')
                ->with('error', 'Activate a different QR code before deleting this one.');
        }

        // Deposits keep a reference to the QR they were paid against, so the
        // row is removed but past submissions simply lose the link.
        Storage::disk(Uploads::disk())->delete($paymentQrCode->path);

        $paymentQrCode->delete();

        return redirect()->route('payment-qr.index')
            ->with('status', 'The QR code was deleted.');
    }
}
