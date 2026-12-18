# Withdrawal charges: approved charges are not asked for again

## What changed

The customer used to be asked for every published withdrawal charge (GST, platform fee, …) on
**every** withdrawal. Now a charge is skipped once the customer has paid it **and an admin has
approved (verified) that payment**.

| Customer's payment for the charge | Shown in the popups? | Required on `POST /api/withdrawals`? |
|---|---|---|
| Never paid | Yes | Yes |
| Paid, **pending** admin approval | Yes | Yes |
| Paid, **verified** by admin | **No** | **No** |
| Paid, **rejected** by admin | Yes (must pay again) | Yes |

This is per customer and per charge. If a customer has had GST approved but not the platform fee,
they only see the platform fee. Other customers are not affected.

The admin approves a payment the same way as before: **Withdrawals → open the request → Verify** on
the charge payment. Nothing new is needed in the admin panel.

## API changes

No new endpoints, no new fields, and the response shapes are unchanged. Only *which* charges come
back has changed.

### `GET /api/withdrawals/charges?amount=…`

Charges whose payment has been verified are left out of `data`. `step`, `step_count`, `meta.total`
and `meta.total_paise` are worked out from what is left.

Example: two charges are published, and the customer's GST payment was approved on an earlier
withdrawal.

```jsonc
{
  "data": [
    {
      "charge_id": 4,
      "step": 1,          // was step 2 before
      "step_count": 1,    // was 2 before
      "title": "Platform fee",
      "amount_paise": 9900,
      "amount": "₹99.00"
      // … other fields as before
    }
  ],
  "meta": {
    "step_count": 1,
    "total_paise": 9900,
    "total": "₹99.00",
    "paid": []
  }
}
```

If every charge has been approved, `data` is an empty list:

```jsonc
{ "data": [], "meta": { "step_count": 0, "total_paise": 0, "total": "₹0.00", "paid": [] } }
```

### `POST /api/withdrawals/charges/{charge_id}/pay`

Paying a charge whose payment has already been verified is refused:

```jsonc
// 422
{ "message": "You have already paid this charge. Start the withdrawal again." }
```

This only happens if the app is showing an old list. It has the same shape as the existing
"no longer being collected" and "does not apply to your account" errors: a `message` with no field
errors.

### `POST /api/withdrawals`

Approved charges are no longer required. Send `charge_payment_ids` for the charges the customer
paid in this walk, as before. When the charge list was empty, leave `charge_payment_ids` out.

## What the frontend needs to check

No new screens or fields are needed. If the app already follows the existing API, this works without
changes. Check these three things:

1. **An empty charge list skips the popups.** When `data` is `[]` (or `meta.step_count` is `0`), go
   straight to the withdrawal form. Do not show an empty popup, an error, or a "Step 1 of 0" screen.
   This used to happen only when no charges were published, so it may not have been tested.

2. **Fetch the list every time.** Call `GET /api/withdrawals/charges` each time the customer taps
   withdraw. Do not cache the list or hardcode the charges, or approved charges will keep showing.

3. **Handle the new 422 on pay.** On a `422` from `.../pay` with no field errors, show `message` and
   reload `GET /api/withdrawals/charges`. A `422` on `reference` is still the "UTR already used"
   case: keep the popup open.

Optional: since a charge keeps showing until the admin approves it, a customer who withdraws again
soon after may see the same charge again. If that is likely to cause support questions, the app can
show a short note, for example "Charges are confirmed after admin verification."

## Backend implementation

| File | Change |
|---|---|
| `app/Models/WithdrawalChargePayment.php` | New `settledBy($user)` scope: this customer's payments with status `verified`. |
| `app/Models/WithdrawalCharge.php` | New `notAlreadyPaidBy($user)` scope and `alreadyPaidBy($user)` method. `sequence($user)` now leaves out already-paid charges. `sequence(null)` (the admin preview) is unchanged. |
| `app/Http/Controllers/Api/WithdrawalChargeController.php` | `pay` returns 422 for a charge the customer has already had verified. |
| `API.md` | Withdrawal charges section updated. |
| `tests/Feature/Money/WithdrawalChargeFlowTest.php` | Tests for the approved, pending and rejected cases. |

`sequence($user)` is used both to build the popup list and to check the payout form, so the two
always agree.

Tests: `php artisan test tests/Feature/Money/WithdrawalChargeFlowTest.php` passes all 35 tests.
