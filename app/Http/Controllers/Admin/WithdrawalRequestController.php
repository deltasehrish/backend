<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ChargePaymentStatus;
use App\Enums\TransactionType;
use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Concerns\ClaimsStatusTransition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PayWithdrawalRequest;
use App\Http\Requests\Admin\ReviewNoteRequest;
use App\Http\Requests\Admin\VerifyChargePaymentRequest;
use App\Models\WithdrawalChargePayment;
use App\Models\WithdrawalRequest;
use App\Services\WalletService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WithdrawalRequestController extends Controller
{
    use ClaimsStatusTransition;

    public function __construct(protected WalletService $wallets) {}

    /**
     * The payout queue.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status', WithdrawalStatus::Pending->value);
        $search = trim((string) $request->query('search', ''));

        $withdrawals = WithdrawalRequest::query()
            ->with('user')
            ->when(WithdrawalStatus::tryFrom((string) $status), fn ($query, $case) => $query->where('status', $case))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('upi_id', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('mobile_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('withdrawals.index', [
            'withdrawals' => $withdrawals,
            'status' => $status,
            'search' => $search,
            'pendingCount' => WithdrawalRequest::where('status', WithdrawalStatus::Pending)->count(),
            'approvedCount' => WithdrawalRequest::where('status', WithdrawalStatus::Approved)->count(),
        ]);
    }

    /**
     * A single payout request, with the UPI details to send money to.
     */
    public function show(WithdrawalRequest $withdrawalRequest): View
    {
        $withdrawalRequest->load(['user', 'approver', 'payer', 'chargePayments.verifier']);

        $recentRejectReasons = WithdrawalRequest::whereNotNull('admin_note')
            ->where('admin_note', '!=', '')
            ->latest('id')
            ->pluck('admin_note')
            ->unique()
            ->take(12)
            ->values();

        return view('withdrawals.show', [
            'withdrawal' => $withdrawalRequest,
            'wallet' => $withdrawalRequest->user->ensureWallet(),
            'recentRejectReasons' => $recentRejectReasons,
        ]);
    }

    /**
     * Approve the request. The money stays held — it only leaves the wallet
     * once the transfer has actually been sent and recorded below.
     */
    public function approve(Request $request, WithdrawalRequest $withdrawalRequest): RedirectResponse
    {
        $this->claim(
            WithdrawalRequest::whereKey($withdrawalRequest->getKey()),
            WithdrawalStatus::Pending,
            [
                'status' => WithdrawalStatus::Approved,
                'approved_by' => $request->user()->getKey(),
                'approved_at' => now(),
            ],
            'This withdrawal has already been handled by someone else.'
        );

        return redirect()->route('withdrawals.show', $withdrawalRequest)
            ->with('status', 'Approved. Send the money by UPI, then record the reference here.');
    }

    /**
     * Record that the transfer has been made and take the money out.
     */
    public function pay(PayWithdrawalRequest $request, WithdrawalRequest $withdrawalRequest): RedirectResponse
    {
        DB::transaction(function () use ($request, $withdrawalRequest) {
            $this->claim(
                WithdrawalRequest::whereKey($withdrawalRequest->getKey()),
                WithdrawalStatus::Approved,
                [
                    'status' => WithdrawalStatus::Paid,
                    'payment_reference' => $request->validated('payment_reference'),
                    'admin_note' => $request->validated('admin_note'),
                    'paid_by' => $request->user()->getKey(),
                    'paid_at' => now(),
                ],
                'This withdrawal has already been marked paid.'
            );

            // Hold and balance come down together, so the funds are never
            // briefly spendable on their way out of the wallet.
            $this->wallets->settleHold(
                $withdrawalRequest->user->ensureWallet(),
                $withdrawalRequest->amount_paise,
                TransactionType::WithdrawalPaid,
                $withdrawalRequest,
                $request->user(),
                "Paid to {$withdrawalRequest->upi_id}"
            );
        });

        return redirect()->route('withdrawals.index')
            ->with('status', sprintf(
                '%s was paid to %s and removed from the wallet.',
                Money::format($withdrawalRequest->amount_paise),
                $withdrawalRequest->upi_id
            ));
    }

    /**
     * Mark one of the charges the customer paid as checked against the
     * statement, or turn it down.
     *
     * Deliberately independent of the payout's own status: the charges are
     * collected through separate QR codes, so verifying them is a separate
     * judgement from deciding whether to send the money.
     */
    public function verifyCharge(
        VerifyChargePaymentRequest $request,
        WithdrawalRequest $withdrawalRequest,
        WithdrawalChargePayment $chargePayment,
    ): RedirectResponse {
        // The nested model is resolved on its own id, so this is what stops a
        // payment being verified through somebody else's withdrawal.
        abort_unless($chargePayment->withdrawal_request_id === $withdrawalRequest->getKey(), 404);

        $verified = $request->validated('decision') === 'verify';

        $chargePayment->forceFill([
            'status' => $verified ? ChargePaymentStatus::Verified : ChargePaymentStatus::Rejected,
            'admin_note' => $request->validated('admin_note'),
            'verified_by' => $request->user()->getKey(),
            'verified_at' => now(),
        ])->save();

        return redirect()->route('withdrawals.show', $withdrawalRequest)->with(
            'status',
            $verified
                ? "\"{$chargePayment->title}\" was marked as received."
                : "\"{$chargePayment->title}\" was rejected."
        );
    }

    /**
     * Turn the request down and give the customer their money back.
     */
    public function reject(ReviewNoteRequest $request, WithdrawalRequest $withdrawalRequest): RedirectResponse
    {
        DB::transaction(function () use ($request, $withdrawalRequest) {
            // Approved-but-unpaid can still be rejected: nothing has been sent
            // yet, so the hold simply lifts.
            $this->claim(
                WithdrawalRequest::whereKey($withdrawalRequest->getKey()),
                [WithdrawalStatus::Pending, WithdrawalStatus::Approved],
                [
                    'status' => WithdrawalStatus::Rejected,
                    'admin_note' => $request->validated('admin_note'),
                    'approved_by' => $request->user()->getKey(),
                    'approved_at' => now(),
                ],
                'This withdrawal has already been paid or handled.'
            );

            $reason = $request->validated('admin_note');

            $this->wallets->release(
                $withdrawalRequest->user->ensureWallet(),
                $withdrawalRequest->amount_paise,
                TransactionType::WithdrawalRelease,
                $withdrawalRequest,
                $request->user(),
                $reason ?: 'Declined by admin'
            );
        });

        return redirect()->route('withdrawals.index')
            ->with('status', 'The withdrawal was rejected and the funds are spendable again.');
    }
}
