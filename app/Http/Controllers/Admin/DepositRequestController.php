<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DepositStatus;
use App\Enums\TransactionType;
use App\Http\Controllers\Concerns\ClaimsStatusTransition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveDepositRequest;
use App\Http\Requests\Admin\ReviewNoteRequest;
use App\Models\DepositRequest;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DepositRequestController extends Controller
{
    use ClaimsStatusTransition;

    public function __construct(protected WalletService $wallets) {}

    /**
     * The review queue, pending first.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status', DepositStatus::Pending->value);
        $search = trim((string) $request->query('search', ''));

        $deposits = DepositRequest::query()
            ->with('user')
            ->when(DepositStatus::tryFrom((string) $status), fn ($query, $case) => $query->where('status', $case))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($query) => $query->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('mobile_number', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('deposits.index', [
            'deposits' => $deposits,
            'status' => $status,
            'search' => $search,
            'pendingCount' => DepositRequest::pending()->count(),
        ]);
    }

    /**
     * A single submission, with everything needed to check it off against the
     * bank statement.
     */
    public function show(DepositRequest $depositRequest): View
    {
        $depositRequest->load(['user', 'reviewer', 'paymentQrCode']);

        $recentTitles = WalletTransaction::whereNotNull('title')
            ->where('title', '!=', '')
            ->latest('id')
            ->pluck('title')
            ->unique()
            ->take(12)
            ->values();

        $recentNotes = DepositRequest::whereNotNull('admin_note')
            ->where('admin_note', '!=', '')
            ->latest('id')
            ->pluck('admin_note')
            ->unique()
            ->take(12)
            ->values();

        return view('deposits.show', [
            'deposit' => $depositRequest,
            'wallet' => $depositRequest->user->ensureWallet(),
            'recentTitles' => $recentTitles,
            'recentNotes' => $recentNotes,
        ]);
    }

    /**
     * Verify the payment and credit the customer's wallet.
     */
    public function approve(ApproveDepositRequest $request, DepositRequest $depositRequest): RedirectResponse
    {
        $paise = $request->paise();
        $title = $request->validated('title') ?: null;
        $note = $request->validated('admin_note');
        $ref = filled($depositRequest->reference) ? "Ref {$depositRequest->reference}" : null;
        $desc = $note ? ($ref ? "{$note} ({$ref})" : $note) : $ref;

        DB::transaction(function () use ($request, $depositRequest, $paise, $desc, $title) {
            // Claim the row first: if this returns nothing the deposit was
            // already handled, and we bail out before any money moves.
            $this->claim(
                DepositRequest::whereKey($depositRequest->getKey()),
                DepositStatus::Pending,
                [
                    'status' => DepositStatus::Approved,
                    'credited_paise' => $paise,
                    'admin_note' => $request->validated('admin_note'),
                    'reviewed_by' => $request->user()->getKey(),
                    'reviewed_at' => now(),
                ],
                'This deposit has already been reviewed by someone else.'
            );

            $this->wallets->credit(
                $depositRequest->user->ensureWallet(),
                $paise,
                TransactionType::Deposit,
                $depositRequest,
                $request->user(),
                $desc,
                $title
            );
        });

        return redirect()->route('deposits.index')
            ->with('status', sprintf(
                '%s was added to %s\'s wallet.',
                Money::format($paise),
                $depositRequest->user->name
            ));
    }

    /**
     * Turn the submission down. No money moves, so this is just a status flip.
     */
    public function reject(ReviewNoteRequest $request, DepositRequest $depositRequest): RedirectResponse
    {
        $this->claim(
            DepositRequest::whereKey($depositRequest->getKey()),
            DepositStatus::Pending,
            [
                'status' => DepositStatus::Rejected,
                'admin_note' => $request->validated('admin_note'),
                'reviewed_by' => $request->user()->getKey(),
                'reviewed_at' => now(),
            ],
            'This deposit has already been reviewed by someone else.'
        );

        return redirect()->route('deposits.index')
            ->with('status', 'The deposit was rejected and the customer can see your note.');
    }
}
