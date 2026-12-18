# Delta Global API

Everything the customer app talks to. Fifteen JSON endpoints covering sign-in, the wallet, UPI
deposits, AI trading and payouts. The admin side is a separate Blade panel — you never call it, but
every flow below finishes when a human there presses a button.

| | |
|---|---|
| Base URL | `{APP_URL}/api` — currently `http://localhost/api` |
| Auth | JWT bearer token |
| Token TTL | 60 minutes (`expires_in` is returned in seconds) |
| Money | Integer paise |
| Dates | ISO 8601 with offset, e.g. `2026-08-16T09:30:22+00:00` |

Every JSON sample below was captured from live responses, not written by hand.

---

## Contents

- [The money contract](#the-money-contract)
- [The waiting model](#the-waiting-model)
- [Errors](#errors)
- [Enums](#enums)
- [Authentication](#authentication)
- [Wallet & status](#wallet--status)
- [Deposits](#deposits)
- [AI trading](#ai-trading)
- [Withdrawals](#withdrawals)
- [Questions & answers](#questions--answers)
- [Local setup](#local-setup)

---

## The money contract

Every amount crosses the wire **twice**: as an integer of paise, and as a pre-formatted display
string. The `*_paise` field is the authoritative one — it is the only value you should ever do
arithmetic on. The twin without the suffix is already rendered with the rupee sign and Indian digit
grouping, so you never have to reimplement it.

```jsonc
// GET /api/wallet
{
  "data": {
    "balance_paise":   500000,          // do maths on this
    "balance":         "₹5,000.00",     // render this
    "locked_paise":    150000,
    "locked":          "₹1,500.00",
    "available_paise": 350000,
    "available":       "₹3,500.00"
  }
}
```

> **Do not use floats.** 100 paise = ₹1. Never convert to a JS number of rupees to add or compare —
> `0.1 + 0.2` is exactly the bug this design exists to prevent. Keep everything in paise integers and
> only divide by 100 at the last moment, or just use the preformatted string.

**Balance, locked, available.** `balance` is everything the customer owns. `locked` is the slice
committed to a live trading run or a pending payout — still theirs, but not spendable.
`available = balance − locked` is what any new action can draw on, and it is the number the
"Start trading" and "Withdraw" screens must gate on.

**Sending amounts up.** Requests take rupees as a *string*, matching `^\d{1,9}(\.\d{1,2})?$` — up to
nine digits, at most two decimals, no commas or symbols. `"2500"` and `"2500.50"` are both fine;
`"2,500"` and `"₹2500"` are rejected.

---

## The waiting model

All three money flows end in a manual admin step, so the app is always waiting on a human. Rather
than polling four endpoints to render one spinner, poll [`GET /api/status`](#get-apistatus) — it
returns the wallet plus every outstanding request in a single call, with two booleans you can drive
the whole UI from.

| Flag | Meaning |
|---|---|
| `is_waiting` | True when anything is outstanding: a deposit awaiting verification, a live trading run, or an unpaid payout. Drive the global "pending" indicator off this. |
| `can_start_trading` | True only when there is no open run **and** available balance is above zero. Use it to enable or disable the Start AI Trading button. |

### The three state machines

Only these transitions exist; anything else is a `409`.

**Deposit**

```
pending ──→ approved
        └─→ rejected
```

Money: nothing moves until `approved`, which credits the wallet.

**Trading run**

```
pending ──→ running ──→ completed
        └─→ rejected
```

Money: locked at start · released plus profit on `completed` · released untouched on `rejected`.
A `running` run can no longer be rejected — it has to be settled.

**Withdrawal**

```
pending ──→ approved ──→ paid
   │            │
   └────────────┴─────→ rejected
```

Money: locked on submit · leaves the wallet only on `paid` · returned on `rejected`. Once `paid`,
nothing can reverse it.

### Consequences worth designing for

- **Trading commits everything.** Starting a run locks the entire available balance, so `available`
  drops to zero and withdrawals will be refused until it settles. Only one run can be open at a time.
- **Deposits during a run stay spendable.** Money credited while a trade is live lands in available,
  not in the run — so a customer can deposit and then withdraw mid-run.

---

## Errors

Every failure is JSON with a `message` you can show the customer as-is. Validation failures add a
Laravel `errors` map for field-level display.

| Status | When | Shape |
|---|---|---|
| `401` | Missing, invalid or expired token. An expired one says so explicitly, so you can trigger a silent refresh instead of bouncing to login. | `{ message }` |
| `409` | The action conflicts with current state — starting a second trading run while one is open. | `{ message }` |
| `422` | Validation failed, or the wallet cannot cover the request. | `{ message, errors }` |
| `429` | Rate limit hit. Respect `Retry-After`. | `{ message }` |

Validation failure:

```json
{
  "message": "You can withdraw up to ₹3,500.00 right now.",
  "errors": {
    "amount": ["You can withdraw up to ₹3,500.00 right now."]
  }
}
```

Expired token — refresh rather than logging the customer out:

```json
{ "message": "Your session has expired. Refresh the token or sign in again." }
```

Missing or malformed token:

```json
{ "message": "Unauthenticated." }
```

---

## Enums

Statuses arrive as a machine value plus a ready-to-display `status_label`. Switch on the value;
render the label.

| Field | Values |
|---|---|
| `deposit.status` | `pending` · `approved` · `rejected` |
| `trading.status` | `pending` · `running` · `completed` · `rejected` |
| `withdrawal.status` | `pending` · `approved` · `paid` · `rejected` |
| `withdrawal.charges[].status` | `pending` · `verified` · `rejected` |
| `withdrawal_charge.type` | `fixed` · `percent` |
| `transaction.type` | `deposit` · `trade_lock` · `trade_payout` · `trade_release` · `withdrawal_lock` · `withdrawal_paid` · `withdrawal_release` · `adjustment` |

Each request resource also carries a boolean shortcut so you don't have to compare strings: deposits
expose `is_pending`; trading runs and withdrawals expose `is_open`, true while the money is still
held.

---

## Authentication

Register or log in to get a bearer token, then send `Authorization: Bearer <token>` on everything
else. Tokens last 60 minutes; `expires_in` comes back in seconds so you can refresh ahead of expiry.
Logging out blacklists the token immediately.

### `POST /api/auth/register`

`public` · `6 / min`

Creates a customer account with the `user` role and an empty wallet, and returns a token — no
separate login call needed.

| Field | | Rules |
|---|---|---|
| `name` | req | Max 255 characters. |
| `email` | req | Valid, lowercase, unique across accounts. |
| `mobile_number` | req | 10–20 digits, optional leading `+`. Unique. |
| `password` | req | At least 8 characters. |
| `password_confirmation` | req | Must match `password`. |

**201 Created**

```jsonc
{
  "data": {
    "id": 1,
    "name": "Asha Rao",
    "email": "asha@example.com",
    "mobile_number": "9876543210",
    "email_verified_at": null,
    "created_at": "2026-08-16T09:30:08+00:00",
    "roles": [{ "id": 3, "name": "user", "label": "User" }],
    "permissions": []
  },
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "token_type": "bearer",
  "expires_in": 3600
}
```

### `POST /api/auth/login`

`public` · `5 failures / min`

Takes `email` and `password`; returns the same envelope as register. Bad email and bad password give
the *same* message on purpose, so don't try to distinguish them in the UI. After five failures the
pair is locked out for a minute and the error tells the customer how long.

**Routing after login.** The response includes `roles` and `permissions` — send anyone holding
`admin` or `manager` to the web panel instead of the app. Staff accounts are refused by the panel's
own login form, and customers have empty `permissions`.

### `POST /api/auth/refresh`

`accepts an expired token`

Send the old token in the `Authorization` header; get a fresh one back in the login envelope. This
sits outside the auth guard deliberately, so a recently-expired token still works here. Returns
`401` if it is too far gone to refresh.

### `GET /api/auth/me`

`bearer`

The signed-in account with its roles and permissions. Use it to rehydrate a session on app boot.

### `POST /api/auth/logout`

`bearer`

Blacklists the token so it stops working immediately. Always answers `200`, even for an already-dead
token — the caller is logged out either way.

```json
{ "message": "Logged out." }
```

---

## Wallet & status

### `GET /api/status`

`bearer`

**The endpoint to poll.** Wallet plus everything outstanding in one call. `active_trade` is a single
object or `null` — only one run can be open. The two lists hold full request objects, so you can
render a pending card without a second fetch.

**200 OK**

```jsonc
{
  "data": {
    "wallet": {
      "balance_paise": 500000,   "balance": "₹5,000.00",
      "locked_paise": 500000,    "locked": "₹5,000.00",
      "available_paise": 0,      "available": "₹0.00"
    },

    "pending_deposits":    [ /* deposit objects awaiting verification */ ],
    "active_trade":        { /* trading object, or null */ },
    "pending_withdrawals": [ /* payouts not yet paid or rejected */ ],

    "is_waiting":        true,   // show the global pending state
    "can_start_trading": false   // enable/disable the button
  }
}
```

### `GET /api/wallet`

`bearer`

Just the balance. Every customer has a wallet from the moment they register, so this never 404s.
Shape is shown in [The money contract](#the-money-contract).

### `GET /api/wallet/transactions`

`bearer` · `paginated`

The append-only ledger behind the balance, newest first. Every movement is here, so this is your
transaction history screen. `?per_page=` defaults to 20, caps at 100.

`amount_paise` is **signed** — negative means money left the wallet. Holds and releases carry
`amount_paise: 0` with a non-zero `locked_delta_paise`, because reserving money doesn't change the
balance. `balance_after_paise` is the snapshot taken at that moment.

```jsonc
{
  "id": 4,
  "type": "trade_payout",
  "type_label": "Trading settled",  // admin-written title on adjustments
  "title": null,                    // set only on admin adjustments
  "amount_paise": 125075,          // signed
  "amount": "₹1,250.75",
  "locked_delta_paise": -500000,   // stake released
  "balance_after_paise": 625075,
  "balance_after": "₹6,250.75",
  "description": "Trading run #1 settled",
  "created_at": "2026-08-16T09:30:23+00:00"
}
```

**Pagination envelope** — shared by every list endpoint:

```jsonc
{
  "data": [ /* … */ ],
  "links": { "first": "…?page=1", "last": "…?page=1", "prev": null, "next": null },
  "meta":  { "current_page": 1, "last_page": 1, "per_page": 20, "total": 1, "from": 1, "to": 1 }
}
```

---

## Deposits

Show the QR, let the customer pay in their own UPI app, then collect the reference on a form.
Nothing reaches the wallet until an admin matches it against the bank statement — so the screen
after submit is a pending state, not a success state.

### `GET /api/payment-qr`

`bearer`

The QR code to scan. `image_url` is absolute and can go straight into an `<img src>`. If the admin
hasn't uploaded one yet this returns **200 with `data: null`**, not a 404 — render a "payments
unavailable" message rather than treating it as an error to retry.

```json
{
  "data": {
    "id": 1,
    "label": "Primary",
    "upi_id": "delta@okaxis",
    "image_url": "http://localhost/storage/payment-qr/live.png",
    "updated_at": "2026-08-16T09:30:10+00:00"
  }
}
```

### `POST /api/deposits`

`bearer` · `12 / min` · `multipart if screenshot`

Records the claim and puts it in the admin queue. The wallet is untouched — the response comes back
with `status: "pending"` and `is_pending: true`.

| Field | | Rules |
|---|---|---|
| `amount` | req | Rupees as a string, e.g. `"2500.50"`. |
| `reference` | req | UTR / transaction reference, 6–60 chars. **Unique across all accounts** — one bank payment, one claim. |
| `payer_name` | opt | Max 255. |
| `payer_upi_id` | opt | Max 255. |
| `paid_at` | opt | A date, not in the future. |
| `screenshot` | opt | png / jpg / jpeg / webp, max 4 MB. |

**201 Created**

```jsonc
{
  "data": {
    "id": 1,
    "status": "pending",
    "status_label": "Awaiting verification",
    "is_pending": true,
    "amount_paise": 250050,
    "amount": "₹2,500.50",
    "credited_paise": null,   // what actually landed, once verified
    "credited": null,
    "reference": "UTR123456789",
    "payer_name": "Asha Rao",
    "payer_upi_id": "asha@okhdfc",
    "paid_at": null,
    "admin_note": null,       // the reason, if rejected
    "reviewed_at": null,
    "created_at": "2026-08-16T09:30:22+00:00"
  },
  "message": "Payment submitted. We will verify it and top up your wallet shortly."
}
```

**The admin can credit a different amount** than was claimed — they credit what the bank statement
says. Show `credited` rather than `amount` once it is non-null.

### `GET /api/deposits`

`bearer` · `paginated · 20`

The customer's own submissions, newest first. Scoped to the token holder — you cannot see anyone
else's.

---

## AI trading

### `POST /api/trading/start`

`bearer` · `12 / min` · **no request body**

**Takes no amount.** Pressing the button commits the customer's entire available balance, which is
why the response echoes back exactly what was committed — show that figure on the confirmation,
don't assume the client-side number is still current.

The response includes a fresh `wallet` so you can update the balance without a follow-up call. Note
`available_paise` is now zero while `balance_paise` is unchanged: the money is still theirs, just
held.

**201 Created**

```jsonc
{
  "data": {
    "id": 1,
    "status": "pending",
    "status_label": "Waiting for the desk",
    "is_open": true,
    "amount_paise": 500000,     // what was actually committed
    "amount": "₹5,000.00",
    "profit_paise": null,       // signed once settled; negative is a loss
    "profit": null,
    "returned_paise": null,     // stake + profit
    "returned": null,
    "admin_note": null,
    "started_at": null,
    "completed_at": null,
    "created_at": "2026-08-16T09:30:23+00:00"
  },
  "wallet": { "balance_paise": 500000, "locked_paise": 500000, "available_paise": 0, /* … */ },
  "message": "₹5,000.00 has been committed to AI trading. We will let you know when it settles."
}
```

| Status | Meaning |
|---|---|
| `409` | A run is already open. *"A trading run is already in progress. It has to settle before you can start another."* |
| `422` | Nothing available to commit. *"There is nothing available to trade. Add money to your wallet first."* |

### `GET /api/trading`

`bearer` · `paginated · 20`

The customer's run history, newest first. Once a run is `completed`, `profit_paise` is signed —
negative for a loss, never worse than the stake — and `returned_paise` is what actually landed back
in the wallet.

---

## Withdrawals

A payout may have **charges** attached to it — GST, a platform fee, whatever the desk collects. Each
charge is its own popup with its own QR code, and the customer pays them one at a time *before* the
payout form is accepted. The charges are collected through those QRs, so they are **not** deducted:
the customer still receives the full `amount` they asked for.

The flow is:

1. Customer types an amount → `GET /api/withdrawals/charges?amount=…`
2. For each step it returns, show a popup → `POST /api/withdrawals/charges/{id}/pay`
3. When every step is paid → `POST /api/withdrawals` with the ids collected along the way

If step 1 returns an empty list, skip straight to step 3 — that is the "nothing is being collected"
case, not an error.

A charge the customer has already paid is not returned again once an admin has **verified** that
payment. While it is still pending, or if it was rejected, the charge keeps appearing.

### `GET /api/withdrawals/charges`

`bearer`

The popups to walk the customer through, in order. Pass the amount they typed: percentage charges
are worked out against it.

The list is personal to the signed-in customer. The admin can set a charge up for all customers or
only for selected ones, so this returns the all-customers charges plus any set up for this
customer, merged into one sequence. Two customers can get different lists, different `step_count`s
and different totals. Always render what comes back for the current token rather than caching it
across accounts.

| Field | | Rules |
|---|---|---|
| `amount` | opt | Rupees as a string. Percentage charges resolve to ₹0 without it. |

**200 OK**

```jsonc
{
  "data": [
    {
      "charge_id": 3,
      "step": 1,               // 1-based — render "Step 1 of 2" directly
      "step_count": 2,
      "title": "GST",
      "description": "Goods and services tax",
      "instructions": "Scan the QR, pay the exact amount, then enter the UTR.",
      "type": "percent",       // or "fixed"
      "rule": "18% of the withdrawal",
      "percent": 18.0,         // null when type is "fixed"
      "amount_paise": 27000,
      "amount": "₹270.00",
      "upi_id": "gst@okhdfc",  // show under the QR as a manual fallback
      "qr_image_url": "https://…/gst-qr.png"
    }
    // … step 2
  ],
  "meta": {
    "step_count": 2,
    "total_paise": 36900,
    "total": "₹369.00",
    // Charges already paid in a walk that was not finished. Use these to
    // resume instead of charging the customer a second time.
    "paid": [ { "id": 12, "charge_id": 3, /* … */ } ]
  }
}
```

### `POST /api/withdrawals/charges/{charge_id}/pay`

`bearer` · `20 / min` · `multipart/form-data` when a screenshot is attached

Call this as each popup is closed — **not** batched at the end. The money has genuinely left the
customer's account by then, so it is recorded straight away: if they abandon the flow halfway, the
payment still shows up for an admin to act on rather than vanishing.

The form is **the same one as `POST /api/deposits`** — same fields, same rules — with one difference:
the charge amount is fixed by the system, so it is displayed rather than typed. Reuse the deposit
form component here.

| Field | | Rules |
|---|---|---|
| `amount` | req | The **withdrawal** amount in rupees, not the charge. Percentage charges resolve against it. Not a user field — send back what they typed on the withdrawal screen. |
| `reference` | opt | UTR / transaction reference, 6–60 chars. Can be left out or sent blank; it then comes back as `null`. When given, it is **unique across all charge payments** — one UPI payment, one claim, so the same UTR can't be entered on two popups. |
| `payer_name` | opt | Max 255. |
| `payer_upi_id` | opt | Max 255. |
| `paid_at` | opt | A date, not in the future. |
| `screenshot` | opt | png / jpg / jpeg / webp, ≤ 4 MB. |

**201 Created** — keep `data.id`; it is what step 3 needs.

```jsonc
{
  "data": {
    "id": 12,
    "charge_id": 3,
    "title": "GST",
    "rule": "18% of the withdrawal",
    "amount_paise": 27000,
    "amount": "₹270.00",
    "upi_id": "gst@okhdfc",
    "reference": "UTR99887766",
    "payer_name": "Asha Rao",
    "payer_upi_id": "asha@okhdfc",
    "paid_at": null,
    "screenshot_url": null,
    "status": "pending",       // pending · verified · rejected
    "status_label": "Awaiting verification",
    "admin_note": null,
    "verified_at": null,
    "created_at": "2026-09-19T09:30:37+00:00"
  },
  "message": "₹270.00 recorded for GST. It will be verified along with your withdrawal."
}
```

A `422` with **no** field errors means the charge can't be paid by this customer any more: either
the admin stood it down, took this customer off it, or the customer's payment for it has already been
verified. Restart the walk
from `GET /api/withdrawals/charges`. A `422` on `reference` is the
ordinary "this UTR was already submitted" (or too short) case: keep the popup open and let them
correct it or clear the field. The UTR field should not be marked required in the UI.

### `POST /api/withdrawals`

`bearer` · `12 / min`

Submitting **holds the money immediately**, so two forms sent back to back cannot draw on the same
rupees — the second is refused. Prefill the contact fields from `/auth/me`, but send them anyway:
the payout goes to what was approved, not to whatever the profile says later.

| Field | | Rules |
|---|---|---|
| `amount` | req | Rupees as a string. Must not exceed `available_paise`. |
| `name` | req | Max 255. |
| `email` | req | Valid address, max 255. |
| `mobile_number` | req | 10–20 digits, optional leading `+`. |
| `upi_id` | req | `handle@bank` — e.g. `asha@okhdfc`. Where the payout is sent. |
| `charge_payment_ids` | opt\* | The `data.id`s from each `…/pay` call. \*Required in practice whenever charges are published. |

Two `422`s are specific to charges, and both mean "send the customer back through the popups":

- on `charge_payment_ids` — a charge is unpaid, or the ids given belong to someone else or were
  already spent on an earlier withdrawal. The message names what is outstanding.
- on `amount` — *"The charges were paid against a different amount."* The customer changed the
  amount after paying a percentage charge, so what they paid no longer covers what they owe.

Nothing is held when either fires.

**201 Created**

```jsonc
{
  "data": {
    "id": 1,
    "status": "pending",
    "status_label": "Awaiting approval",
    "is_open": true,
    "amount_paise": 150000,
    "amount": "₹1,500.00",

    // What was paid in charges alongside it. Collected through the charge QRs,
    // so the payout above is the full amount — this is not subtracted from it.
    "charge_total_paise": 36900,
    "charge_total": "₹369.00",
    "charges": [ { "id": 12, "title": "GST", "amount": "₹270.00", /* … */ } ],

    "name": "Asha Rao",
    "email": "asha@example.com",
    "mobile_number": "9876543210",
    "upi_id": "asha@okhdfc",

    "admin_note": null,
    "payment_reference": null,  // the UTR of the transfer, once paid
    "approved_at": null,
    "paid_at": null,
    "created_at": "2026-08-16T09:30:37+00:00"
  },
  "wallet": { "available_paise": 350000, /* … */ },
  "message": "₹1,500.00 is on hold and waiting for approval. It will be sent to asha@okhdfc."
}
```

A `422` on `amount` tells the customer their real ceiling: *"You can withdraw up to ₹3,500.00 right
now."* If a trading run is open that ceiling is ₹0.00 — worth explaining in the UI rather than just
disabling the field.

### `GET /api/withdrawals`

`bearer` · `paginated · 20`

The customer's payout history, newest first. `approved` still counts as open — the money is held but
hasn't been sent. `paid` carries the `payment_reference` of the real transfer. Each row carries its
`charges` array, so a customer can see whether the GST they paid has been verified yet.

---

## Questions & answers

### `GET /api/popup-questions`

`public`

The questions to show in a popup when the customer opens the app, written by an admin under
**Questions & Answers** in the panel. Call it on app load and open the popup with what comes back.
Only entries the admin has left visible are returned, already sorted by `sort_order` (lowest first),
so render them in the order given.

The last entry is always the fixed question **"Are you ready for AI trading?"** (correct answer
`"Yes"`). It isn't stored in the database, so it comes back with `"id": null`, `"sort_order": null`
and `"is_fixed": true`. Every other entry has `"is_fixed": false`. Because of it, `data` is never
empty: with nothing published by the admin, the popup is just that one question.

Every question is answered with the same two buttons, listed in `answers` (always `["Yes", "No"]`).
`correct_answer` is the one the admin marked as right. Show it only after the customer has tapped a
button, and tell them whether their pick matched. Nothing is sent back when the customer taps one,
so there is no endpoint to post the choice to.

```json
{
  "data": [
    {
      "id": 1,
      "question": "Have you read the trading terms?",
      "answers": ["Yes", "No"],
      "correct_answer": "Yes",
      "sort_order": 1,
      "is_fixed": false
    },
    {
      "id": null,
      "question": "Are you ready for AI trading?",
      "answers": ["Yes", "No"],
      "correct_answer": "Yes",
      "sort_order": null,
      "is_fixed": true
    }
  ]
}
```

---

## Local setup

| Thing | Detail |
|---|---|
| Base URL | Whatever `APP_URL` is set to, plus `/api`. Currently `http://localhost`. |
| CORS | Allowed origins come from `FRONTEND_URL` in the backend `.env`, comma-separated. Set to `http://localhost:5173` — tell the backend if your dev port differs. |
| Credentials | Not used. The token goes in a header, not a cookie, so `withCredentials` should stay off. |
| Images | QR and screenshot URLs are served from `/storage`, which requires `php artisan storage:link` on the backend (already done). |
| Dates | All timestamps are ISO 8601 with offset, e.g. `2026-08-16T09:30:22+00:00`. |

---

*Delta Global backend · Laravel 12 · JWT (php-open-source-saver/jwt-auth)*
