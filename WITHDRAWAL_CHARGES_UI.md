# Withdrawal charges — UI implementation guide

For the React frontend. The backend is built, tested and documented in [API.md](API.md#withdrawals);
this is the screen-by-screen half.

**The one-line version:** before a payout is accepted, the customer pays one or more charges — GST, a
platform fee — and each charge gets **its own popup with its own QR**. Each popup is the *deposit
form you already have*, with the amount fixed instead of typed.

---

## Contents

- [What the customer sees](#what-the-customer-sees)
- [Reusing the deposit form](#reusing-the-deposit-form)
- [The three calls](#the-three-calls)
- [State to hold](#state-to-hold)
- [Popup anatomy](#popup-anatomy)
- [Every error and what to do](#every-error-and-what-to-do)
- [Resuming an abandoned walk](#resuming-an-abandoned-walk)
- [Edge cases worth getting right](#edge-cases-worth-getting-right)
- [Build checklist](#build-checklist)

---

## What the customer sees

```
┌─ Withdraw screen ──────────────┐
│  Amount    [ 1500        ]     │
│  Name      [ Asha Rao    ]     │
│  Email     [ asha@…      ]     │
│  Mobile    [ 9876543210  ]     │
│  UPI ID    [ asha@okhdfc ]     │
│            [  Withdraw   ]─────┼──▶ GET /withdrawals/charges?amount=1500
└────────────────────────────────┘        returns 2 steps

        ▼                                    ▼
┌─ Popup 1 of 2 ─────────────┐   ┌─ Popup 2 of 2 ─────────────┐
│  GST            ₹270.00    │   │  Platform fee    ₹99.00    │
│  18% of the withdrawal     │   │  ₹99.00                    │
│                            │   │                            │
│     ▓▓▒▓▒▓  ◀── QR for     │   │     ▓▒▓▓▒▓  ◀── a DIFFERENT│
│     ▒▓▓▒▓▓     this charge │   │     ▓▓▒▒▓▓      QR         │
│                            │   │                            │
│  gst@okhdfc                │   │  fees@okhdfc               │
│  ── same form as deposit ──│   │  ── same form as deposit ──│
│  UTR*      [          ]    │   │  UTR*      [          ]    │
│  Paid by   [          ]    │   │  Paid by   [          ]    │
│  From UPI  [          ]    │   │  From UPI  [          ]    │
│  Paid on   [          ]    │   │  Paid on   [          ]    │
│  Screenshot[  Upload  ]    │   │  Screenshot[  Upload  ]    │
│      [ Paid → Continue ]───┼──▶│      [ Paid → Submit  ]────┼──▶ POST /withdrawals
└────────────────────────────┘   └────────────────────────────┘
```

Two things people get wrong on first read:

1. **The QR is different in every popup.** Fees are often collected on different accounts. Never
   cache one QR and reuse it — render `step.qr_image_url` from that step.
2. **The charges are not deducted.** The customer pays them separately through those QRs, so they
   still receive the full ₹1,500. Do not show "you will receive ₹1,131".

---

## Reusing the deposit form

This is the part the backend was specifically shaped for. The body of each popup is the **same form
as the deposit screen** — identical field names, identical rules:

| Field | Deposit | Charge popup |
|---|---|---|
| `amount` | customer types it | **fixed by the system** — render `step.amount`, don't let them edit it |
| `reference` | req, 6–60, unique | identical |
| `payer_name` | opt, max 255 | identical |
| `payer_upi_id` | opt, max 255 | identical |
| `paid_at` | opt, not future | identical |
| `screenshot` | opt, ≤ 4 MB image | identical |

So extract whatever your deposit screen uses into a shared component:

```jsx
// The amount is a prop, not a field. Deposits pass an editable input;
// the charge popup passes a fixed, read-only figure.
<UpiPaymentForm
  qrImageUrl={step.qr_image_url}
  upiId={step.upi_id}
  amount={step.amount}            // "₹270.00"
  amountEditable={false}
  instructions={step.instructions}
  onSubmit={(form) => payCharge(step.charge_id, form)}
/>
```

`reference` is **unique across all charge payments**, exactly as it is for deposits. That is what
stops a customer pasting one UTR into both popups to pay a single charge once — so each popup
genuinely needs its own UTR, and the copy should say so.

The `amount` you POST is the **withdrawal** amount (`"1500"`), not the charge amount. It is how the
server re-resolves percentage charges. Send back what the customer typed on the withdrawal screen.

---

## The three calls

### 1. Get the sequence

```js
GET /api/withdrawals/charges?amount=1500
```

Returns `data` (the ordered steps) and `meta` (`step_count`, `total`, `paid`). Each step carries
`step`, `step_count`, `title`, `description`, `instructions`, `rule`, `amount`, `amount_paise`,
`upi_id`, `qr_image_url`, `charge_id`.

> **`data: []` is a normal answer, not an error.** It means nothing is being collected — skip the
> popups entirely and submit the payout. Do not show a spinner, retry, or block the customer.

### 2. Pay each charge, one at a time

```js
POST /api/withdrawals/charges/{charge_id}/pay
// multipart/form-data when a screenshot is attached
```

Call this **as each popup is closed** — do not hold the forms and batch them at the end. By the time
the customer taps "Paid", real money has left their account. Recording it immediately means an
abandoned flow still leaves something the admin can act on. Keep `data.id` from each response.

### 3. Submit the payout

```js
POST /api/withdrawals
{ amount, name, email, mobile_number, upi_id,
  charge_payment_ids: [12, 13] }   // the data.id from each call above, in order
```

---

## State to hold

```js
const [amount, setAmount]   = useState('');
const [steps, setSteps]     = useState([]);   // from call 1
const [index, setIndex]     = useState(0);    // which popup is open
const [paidIds, setPaidIds] = useState([]);   // data.id from each call 2
```

The flow:

```js
async function onWithdrawPressed(form) {
  const { data, meta } = await api.get('/withdrawals/charges', { params: { amount: form.amount } });

  if (data.length === 0) return submitWithdrawal(form, []);   // nothing to collect

  setSteps(data);
  setPaidIds(meta.paid.map(p => p.id));   // resume anything already paid
  setIndex(meta.paid.length);
}

async function onChargePaid(form) {
  const step = steps[index];
  const { data } = await api.post(`/withdrawals/charges/${step.charge_id}/pay`,
    toFormData({ ...form, amount }));       // the WITHDRAWAL amount

  const ids = [...paidIds, data.id];
  setPaidIds(ids);

  if (index + 1 < steps.length) return setIndex(index + 1);   // next popup
  return submitWithdrawal(withdrawalForm, ids);               // last one — submit
}
```

---

## Popup anatomy

Top to bottom, per step:

| Element | Source | Notes |
|---|---|---|
| Progress | `step.step` / `step.step_count` | "Step 1 of 2". Already 1-based — no arithmetic. |
| Title | `step.title` | Admin-written: "GST", "Platform fee". |
| Subtitle | `step.description` | Optional — hide the line when null. |
| **Amount** | `step.amount` | The hero number. Pre-formatted `"₹270.00"`. |
| Rule | `step.rule` | `"18% of the withdrawal"` or `"₹99.00"`. Shows *why* it is that much. |
| **QR** | `step.qr_image_url` | Absolute URL, straight into `<img src>`. Make it long-press saveable. |
| UPI ID | `step.upi_id` | Under the QR, with a copy button — the fallback when scanning fails. |
| Instructions | `step.instructions` | Optional admin copy. Render as plain text. |
| Form | *deposit form* | See above. |
| Button | — | `"Paid → Continue"`, or `"Paid → Submit"` on the last step. |

Use the pre-formatted `amount` / `total` strings rather than formatting `amount_paise` yourself —
they are already in Indian grouping (`₹1,23,456.78`).

---

## Every error and what to do

| Call | Response | Meaning | Do |
|---|---|---|---|
| pay | `422` on `reference` | UTR already submitted | Keep popup open, show on the field |
| pay | `422` on `paid_at` | Date is in the future | Keep popup open, show on the field |
| pay | `422`, **no** field errors | Admin stood that charge down mid-flow | Close popups, re-fetch the sequence, restart |
| pay | `429` | Rate limit (20/min) | Disable the button, show "please wait a moment" |
| submit | `422` on `charge_payment_ids` | A charge is unpaid, or the ids are not this customer's / already spent | Re-fetch the sequence and reopen from the first unpaid step. The message names what is outstanding. |
| submit | `422` on `amount` | *"The charges were paid against a different amount."* | The customer changed the amount after paying a percentage charge. Send them back to the withdrawal form and restart the walk. |
| submit | `422` on `amount` (ceiling) | Balance moved | Show the real ceiling from the message |

Nothing is held and no withdrawal is created when a submit `422` fires, so restarting is always safe.

> **Guard the amount.** Once the first popup opens, do not let the customer edit the withdrawal
> amount — it is what percentage charges were quoted against. Changing it invalidates everything they
> have paid. Lock the field, or close the popups and restart the walk if they go back.

---

## Resuming an abandoned walk

`meta.paid` on call 1 lists charge payments this customer has made that are **not yet tied to any
withdrawal** — i.e. a walk they started and did not finish.

This exists so you never charge someone twice. If they kill the app after paying GST and come back:

```js
setPaidIds(meta.paid.map(p => p.id));
setIndex(meta.paid.length);          // open at the first UNPAID popup
```

Each entry carries `charge_id`, so for a robust resume, match on that rather than trusting order:

```js
const paidChargeIds = new Set(meta.paid.map(p => p.charge_id));
const firstUnpaid = steps.findIndex(s => !paidChargeIds.has(s.charge_id));
```

Worth showing a small "already paid" note on the steps being skipped, so the jump isn't confusing.

---

## Edge cases worth getting right

- **Back button / dismiss.** Closing a popup must not silently discard the walk. Either block dismiss
  or warn: their payments are recorded, but the payout is not submitted until the last step.
- **No charges published.** `data: []` — go straight to submit. Most installs will start here.
- **Percentage charges with no amount.** If you call the endpoint without `amount`, percentage steps
  come back as ₹0. Always pass the amount.
- **A ₹0 charge.** A percentage of a tiny withdrawal can round to zero. It is still a step and still
  needs a UTR; don't special-case it away.
- **Screenshot size.** 4 MB cap. Compress client-side before upload — phone photos routinely exceed it.
- **Status after submit.** Each charge comes back `status: "pending"`. On the withdrawal history
  screen show the per-charge status from the `charges` array so the customer can see the GST they
  paid being verified.

---

## Build checklist

- [ ] Extract the deposit form into a shared component with `amountEditable`
- [ ] Fetch the sequence on "Withdraw", handle `data: []` by skipping to submit
- [ ] Render one popup per step with **that step's** QR — never a cached one
- [ ] POST each popup as it closes; keep `data.id`
- [ ] Lock the withdrawal amount once the first popup opens
- [ ] Resume from `meta.paid` by `charge_id`
- [ ] Handle the `reference` uniqueness error in-place
- [ ] Handle the two submit-time `422`s by restarting the walk
- [ ] Never show the charges as deducted from the payout
- [ ] Show per-charge status on the withdrawal history screen
