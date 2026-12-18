# Employee attendance, performance warnings and incentives: UI changes

What the app's employee screen needs after the latest backend update. There are three changes:

1. [Attendance](#1-attendance): new, needs UI work. Employees check in and check out.
2. [Performance warnings](#2-performance-warnings): new, needs UI work. Employees see the
   warnings an admin has issued them. There is no limit on how many.
3. [Incentives](#3-incentives): new, needs UI work. Employees see how many incentives an admin
   has given them.

This builds on [EMPLOYEE_LOGIN_UI.md](EMPLOYEE_LOGIN_UI.md), which covers employee login, telling
an employee apart from a customer, and routing employees to their own screen. Everything here goes
on that employee screen.

Base URL for every endpoint is `{APP_URL}/api`. Every endpoint here needs the employee's token:
`Authorization: Bearer <token>`.

---

## Checklist

- [ ] Call `GET /employee/attendance/today` when the employee screen opens
- [ ] Show **Check in**, **Check out** or "Done for today" from the `can_check_in` and `can_check_out` flags
- [ ] Wire the buttons to `POST /employee/attendance/check-in` and `POST /employee/attendance/check-out`
- [ ] Disable each button while its request is in flight
- [ ] Show the `422` message when a check-in or check-out is refused, then refresh today's state
- [ ] Show times in local time; the API sends them in UTC
- [ ] Add an attendance history list from `GET /employee/attendance`, with paging
- [ ] Add a performance warnings section from `GET /employee/performance-warnings`, shown as a count (no limit)
- [ ] Show the incentive count from `GET /employee/incentives`

---

## Who can call these

| Caller | Result |
| --- | --- |
| Employee token | Works |
| Customer token | `403` with `{"message": "This endpoint is only available to employees."}` |
| No token, or expired | `401`, handled the same as today |

A customer never sees the employee screen, so the `403` should only happen if routing is wrong.

---

## 1. Attendance

An employee marks attendance by checking in once a day, and closes the day by checking out. There
is one attendance record per employee per day.

### Endpoints

| Method | Endpoint | Purpose |
| --- | --- | --- |
| GET | `/employee/attendance/today` | Today's record and which button to show |
| POST | `/employee/attendance/check-in` | Check in for today |
| POST | `/employee/attendance/check-out` | Check out for today |
| GET | `/employee/attendance` | History, newest day first, 30 per page |

### Dates and times

- **"Today" is the date in India time** (`Asia/Kolkata`), not UTC. A check-in at 1:00 AM in India
  counts for that same date.
- **`date` is a plain `YYYY-MM-DD` string** that is already the India date. Show it as it is.
  Don't run it through a timezone conversion, or it can shift by a day.
- **`check_in_at`, `check_out_at` and `issued_at` are UTC** ISO 8601 strings. Convert them to
  local time for display. For example, `2026-10-30T03:30:00+00:00` is 9:00 AM in India.

```js
const formatTime = (iso) =>
  new Date(iso).toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' });

formatTime('2026-10-30T03:30:00+00:00'); // "09:00 am" on a device set to India time
```

### The attendance object

All four endpoints return attendance in this shape:

```json
{
  "id": 1,
  "date": "2026-10-30",
  "check_in_at": "2026-10-30T03:30:00+00:00",
  "check_out_at": "2026-10-30T12:00:00+00:00",
  "worked_minutes": 510,
  "status": "checked_out"
}
```

| Field | Type | Notes |
| --- | --- | --- |
| `id` | number | |
| `date` | string | The India date, `YYYY-MM-DD` |
| `check_in_at` | string | When they checked in, UTC |
| `check_out_at` | string or `null` | When they checked out, UTC. `null` while still checked in |
| `worked_minutes` | number or `null` | Whole minutes from check-in to check-out. `null` while still checked in |
| `status` | string | `"checked_in"` or `"checked_out"` |

To show hours worked: `510` minutes is `8h 30m`.

```js
const formatWorked = (m) => `${Math.floor(m / 60)}h ${m % 60}m`;
```

### Today's state

`GET /api/employee/attendance/today`

Call this when the employee screen opens, and again after every check-in or check-out.

**Not checked in yet:**

```json
{
  "data": null,
  "date": "2026-10-30",
  "can_check_in": true,
  "can_check_out": false
}
```

**Checked in, not out yet:**

```json
{
  "data": {
    "id": 1,
    "date": "2026-10-30",
    "check_in_at": "2026-10-30T03:30:00+00:00",
    "check_out_at": null,
    "worked_minutes": null,
    "status": "checked_in"
  },
  "date": "2026-10-30",
  "can_check_in": false,
  "can_check_out": true
}
```

**Checked out:**

```json
{
  "data": {
    "id": 1,
    "date": "2026-10-30",
    "check_in_at": "2026-10-30T03:30:00+00:00",
    "check_out_at": "2026-10-30T12:00:00+00:00",
    "worked_minutes": 510,
    "status": "checked_out"
  },
  "date": "2026-10-30",
  "can_check_in": false,
  "can_check_out": false
}
```

The top-level `date` is today's India date, even when `data` is `null`. Use it for a heading such
as "Thursday, 30 October".

### Which button to show

Decide from the two flags. Don't work it out from the times yourself.

| `can_check_in` | `can_check_out` | Show |
| --- | --- | --- |
| `true` | `false` | **Check in** button |
| `false` | `true` | **Check out** button, and "Checked in at 9:00 AM" |
| `false` | `false` | "Done for today", with check-in time, check-out time and hours worked |

```jsx
function AttendanceCard({ today, onCheckIn, onCheckOut, busy }) {
  if (today.can_check_in) {
    return <button disabled={busy} onClick={onCheckIn}>Check in</button>;
  }

  if (today.can_check_out) {
    return (
      <>
        <p>Checked in at {formatTime(today.data.check_in_at)}</p>
        <button disabled={busy} onClick={onCheckOut}>Check out</button>
      </>
    );
  }

  return (
    <p>
      Done for today: {formatTime(today.data.check_in_at)} to {formatTime(today.data.check_out_at)}
      {' '}({formatWorked(today.data.worked_minutes)})
    </p>
  );
}
```

### Check in

`POST /api/employee/attendance/check-in`

No request body. Returns `201`:

```json
{
  "data": {
    "id": 1,
    "date": "2026-10-30",
    "check_in_at": "2026-10-30T03:30:00+00:00",
    "check_out_at": null,
    "worked_minutes": null,
    "status": "checked_in"
  },
  "message": "Checked in."
}
```

### Check out

`POST /api/employee/attendance/check-out`

No request body. Returns `200`:

```json
{
  "data": {
    "id": 1,
    "date": "2026-10-30",
    "check_in_at": "2026-10-30T03:30:00+00:00",
    "check_out_at": "2026-10-30T12:00:00+00:00",
    "worked_minutes": 510,
    "status": "checked_out"
  },
  "message": "Checked out."
}
```

You can show the `message` as a toast. After either call, refresh with
`GET /employee/attendance/today` so the button matches the backend.

### When a check-in or check-out is refused

The backend returns `422`, with the reason under `errors.attendance`:

```json
{
  "message": "You have already checked in today.",
  "errors": {
    "attendance": ["You have already checked in today."]
  }
}
```

| Message | When |
| --- | --- |
| `You have already checked in today.` | Check in when already checked in today |
| `Check in before checking out.` | Check out with no check-in today |
| `You have already checked out today.` | Check out a second time |

Show the `message`, then refresh today's state. These usually mean the screen was stale, for
example the app was left open from yesterday, or the employee tapped in a second browser tab.

Disable the button while its request is in flight. A double tap can't create two records, but the
second tap gets one of these errors.

The two buttons are rate limited to 30 requests a minute. Past that the backend returns `429`;
show "Too many attempts, try again in a minute."

### Forgotten check-outs

Check-out only applies to today's record. If an employee forgets to check out, that day stays open
for good (`check_out_at` stays `null`) and they check in fresh the next morning. There's no way to
check out of a previous day from the app.

In the history, show such a day as "No check-out": a past `date` with `"status": "checked_in"`.
The admin panel shows the same day as "Did not check out".

### History

`GET /api/employee/attendance?page=1`

Attendance records, newest day first, 30 per page. Same paging shape as `GET /deposits`:

```json
{
  "data": [
    {
      "id": 1,
      "date": "2026-10-30",
      "check_in_at": "2026-10-30T03:30:00+00:00",
      "check_out_at": "2026-10-30T12:00:00+00:00",
      "worked_minutes": 510,
      "status": "checked_out"
    }
  ],
  "links": {
    "first": "https://example.com/api/employee/attendance?page=1",
    "last": "https://example.com/api/employee/attendance?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "path": "https://example.com/api/employee/attendance",
    "per_page": 30,
    "to": 1,
    "total": 1
  }
}
```

`meta` also carries a `links` array of page buttons, left out above. Load the next page while
`meta.current_page < meta.last_page`.

Each row: the date, check-in time, check-out time (or "No check-out" as above), and hours worked.

Days the employee didn't check in have no record, so they don't appear. Don't show them as absent.
The backend doesn't know which days were working days.

---

## 2. Performance warnings

An admin can issue an employee **any number** of performance warnings from the back-office panel,
each with a written reason. There is no limit. The employee can read them but not change, answer or dismiss them.

### Endpoint

`GET /api/employee/performance-warnings`

No request body, no paging.

### Response

```json
{
  "data": [
    {
      "id": 5,
      "reason": "Late to work three days in a row.",
      "issued_at": "2026-10-28T06:15:00+00:00"
    },
    {
      "id": 9,
      "reason": "Missed the weekly target.",
      "issued_at": "2026-10-30T07:40:00+00:00"
    }
  ],
  "meta": {
    "count": 2
  }
}
```

With no warnings, `data` is `[]` and `meta.count` is `0`.

| Field | Notes |
| --- | --- |
| `data[].id` | Use as the React `key` |
| `data[].reason` | Written by the admin. Plain text, can contain line breaks; render with `white-space: pre-line` |
| `data[].issued_at` | When it was issued, UTC |
| `meta.count` | How many warnings the employee has |

`meta.max` has been removed: there is no longer a limit. If the app reads it, it will now be
`undefined`.

### How to show them

- **Number by position, not by `id`.** The list is oldest first, so the first entry is
  "Performance warning 1", the second "Performance warning 2", and so on. An admin can remove a
  warning issued by mistake, so ids have gaps and the count can go down.
- **Show the total as just `meta.count`**, for example "Performance warnings (2)". Don't show
  "of 3" or any other limit.
- **No warnings:** hide the section, or show "No performance warnings".
- **The list can be long.** Make the section scroll, or show the latest few with a "Show all".
  The backend does nothing automatically at any count.

```jsx
function WarningsSection({ warnings, meta }) {
  if (warnings.length === 0) return null;

  return (
    <section>
      <h2>Performance warnings ({meta.count})</h2>
      {warnings.map((warning, index) => (
        <article key={warning.id}>
          <h3>Performance warning {index + 1}</h3>
          <p style={{ whiteSpace: 'pre-line' }}>{warning.reason}</p>
          <small>Issued {formatDate(warning.issued_at)}</small>
        </article>
      ))}
    </section>
  );
}
```

### When to fetch

There's no push notification when a warning is issued. Fetch the list each time the employee
screen opens. A refresh when the app comes back to the foreground is a nice extra.

---

## 3. Incentives

An admin can give an employee incentives from the back-office panel. An incentive has **no amount
and no reason**: it is a count only, with no limit. The employee can see their count but not change
it.

### Endpoint

`GET /api/employee/incentives`

No request body, no paging.

### Response

```json
{
  "data": {
    "count": 3
  }
}
```

With no incentives, `count` is `0`. The count can also go down, because an admin can take one off
if it was added by mistake.

### How to show it

- Show the number, for example "Incentives: 3", as a stat tile or badge on the employee screen.
- At `0`, show "0" or "No incentives yet". Don't hide it as an error.
- There is nothing to list or tap into: no per-incentive details exist.

### When to fetch

Same as warnings: there's no push notification, so fetch it each time the employee screen opens.

---

## Not changing

- Login, logout, `me` and token refresh, as in [EMPLOYEE_LOGIN_UI.md](EMPLOYEE_LOGIN_UI.md).
- The customer app. None of the customer endpoints changed.
- The admin side. Admins issue and remove warnings, add and remove incentives, and view attendance
  in the back-office panel,
  which is server-rendered and needs no frontend work.
