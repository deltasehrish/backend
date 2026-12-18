<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ChargeType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreWithdrawalChargeRequest;
use App\Http\Requests\Admin\UpdateWithdrawalChargeRequest;
use App\Models\Role;
use App\Models\User;
use App\Models\WithdrawalCharge;
use App\Services\WithdrawalChargeService;
use App\Support\Money;
use App\Support\Uploads;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WithdrawalChargeController extends Controller
{
    public function __construct(protected WithdrawalChargeService $charges) {}

    /**
     * The charges customers are walked through, and a worked example of what
     * they add up to.
     */
    public function index(Request $request): View
    {
        $charges = WithdrawalCharge::query()
            ->with(['creator', 'customers:id,name,email'])
            ->withCount('customers')
            ->ordered()
            ->get();

        // Percentage charges mean nothing without an amount to apply them to,
        // so the screen previews the sequence against a sample the admin can
        // change.
        $sample = (string) $request->query('sample', '10000');
        $samplePaise = preg_match('/^\d{1,9}(\.\d{1,2})?$/', $sample) ? Money::toPaise($sample) : 1_000_000;

        return view('withdrawal-charges.index', [
            'charges' => $charges,
            'sample' => $sample,
            'samplePaise' => $samplePaise,
            // Only what every customer pays: charges set up for particular
            // customers come on top of this for them.
            'quote' => $this->charges->quote($samplePaise, null),
        ]);
    }

    /**
     * The form for adding a charge.
     */
    public function create(): View
    {
        return view('withdrawal-charges.create', [
            'charge' => new WithdrawalCharge,
            'types' => ChargeType::cases(),
            // Puts a new charge at the end of the walk by default.
            'nextSortOrder' => (int) WithdrawalCharge::max('sort_order') + 1,
            'customers' => $this->customers(),
            'selectedCustomerIds' => [],
        ]);
    }

    /**
     * Store a new charge and its QR.
     */
    public function store(StoreWithdrawalChargeRequest $request): RedirectResponse
    {
        $charge = new WithdrawalCharge($request->chargeAttributes());

        $charge->qr_path = Uploads::store($request->file('image'), 'withdrawal-charge-qr');
        $charge->qr_original_name = $request->file('image')->getClientOriginalName();
        $charge->created_by = $request->user()->getKey();
        $charge->save();

        $charge->customers()->sync($request->customerIds());

        return redirect()->route('withdrawal-charges.index')
            ->with('status', "\"{$charge->title}\" was added to the withdrawal charges.");
    }

    /**
     * The form for editing a charge.
     */
    public function edit(WithdrawalCharge $withdrawalCharge): View
    {
        return view('withdrawal-charges.edit', [
            'charge' => $withdrawalCharge,
            'types' => ChargeType::cases(),
            'customers' => $this->customers(),
            'selectedCustomerIds' => $withdrawalCharge->customers()->pluck('users.id')->all(),
        ]);
    }

    /**
     * Update a charge, swapping its QR only if a new file was picked.
     */
    public function update(
        UpdateWithdrawalChargeRequest $request,
        WithdrawalCharge $withdrawalCharge,
    ): RedirectResponse {
        $withdrawalCharge->fill($request->chargeAttributes());

        if ($request->hasFile('image')) {
            // The old image is left in place: payments snapshot the path they
            // were shown, so deleting it would blank out the QR on past
            // records an admin may still be checking.
            $withdrawalCharge->qr_path = Uploads::store($request->file('image'), 'withdrawal-charge-qr');
            $withdrawalCharge->qr_original_name = $request->file('image')->getClientOriginalName();
        }

        $withdrawalCharge->save();

        // Cleared when switched back to everyone, so a later switch to
        // "selected" starts from an empty list rather than a forgotten one.
        $withdrawalCharge->customers()->sync($request->customerIds());

        return redirect()->route('withdrawal-charges.index')
            ->with('status', "\"{$withdrawalCharge->title}\" was updated. Customers see the change on their next withdrawal.");
    }

    /**
     * Every customer account, for picking who a charge is collected from.
     *
     * @return Collection<int, User>
     */
    protected function customers(): Collection
    {
        return User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', Role::USER))
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'mobile_number']);
    }

    /**
     * Take a charge out of the sequence, or put it back, without losing it.
     */
    public function toggle(WithdrawalCharge $withdrawalCharge): RedirectResponse
    {
        $withdrawalCharge->forceFill(['is_active' => ! $withdrawalCharge->is_active])->save();

        return redirect()->route('withdrawal-charges.index')->with(
            'status',
            $withdrawalCharge->is_active
                ? "\"{$withdrawalCharge->title}\" is being collected again."
                : "\"{$withdrawalCharge->title}\" is no longer collected."
        );
    }

    /**
     * Delete a charge outright.
     */
    public function destroy(WithdrawalCharge $withdrawalCharge): RedirectResponse
    {
        // Payments snapshot the QR they were shown, so the image is only
        // actually unused — and safe to remove — when nothing was ever paid
        // against this charge. The rows themselves are detached rather than
        // deleted, so the record of money collected survives either way.
        if (! $withdrawalCharge->payments()->exists()) {
            Storage::disk(Uploads::disk())->delete($withdrawalCharge->qr_path);
        }

        $title = $withdrawalCharge->title;

        $withdrawalCharge->delete();

        return redirect()->route('withdrawal-charges.index')
            ->with('status', "\"{$title}\" was deleted. Payments already collected against it are kept.");
    }
}
