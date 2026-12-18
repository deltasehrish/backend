# Employee incentives: UI changes

What the employee app needs so an employee can see their **incentive count**.

An admin gives incentives from the back-office panel. An incentive has **no amount, no reason and
no other details**: it is a count only, with no limit. The employee can see the number but cannot
change it, tap into it, or see a list.

This goes on the employee screen described in [EMPLOYEE_LOGIN_UI.md](EMPLOYEE_LOGIN_UI.md) and
[EMPLOYEE_ATTENDANCE_UI.md](EMPLOYEE_ATTENDANCE_UI.md).

Base URL is `{APP_URL}/api`. The endpoint needs the employee's token:
`Authorization: Bearer <token>`.

---

## Checklist

- [ ] Call `GET /employee/incentives` when the employee screen opens
- [ ] Show `data.count` as a tile or badge labelled "Incentives"
- [ ] Show `0` (or "No incentives yet") when the count is `0`
- [ ] Show a loading state while fetching, and keep the rest of the screen usable if it fails
- [ ] Refetch when the employee screen opens again (and, ideally, when the app returns to the foreground)

---

## Endpoint

`GET /employee/incentives`

No request body, no query parameters, no paging.

### Response: `200 OK`

```json
{
  "data": {
    "count": 3
  }
}
```

| Field | Type | Notes |
| --- | --- | --- |
| `data.count` | integer | How many incentives the employee has. `0` when none. Never negative. |

The count can **go down** as well as up: an admin can take one off if it was added by mistake.
Always show what the API returns; don't cache it or only ever increase it locally.

### Errors

| Status | When | What to do |
| --- | --- | --- |
| `401` | No token, or it expired | Handle the same as every other endpoint (refresh or log out) |
| `403` | A customer token | Shouldn't happen: customers never reach the employee screen. If it does, routing is wrong |
| `5xx` / network | Server or connection problem | Show "—" or a small retry link in the tile. Don't block attendance or warnings |

---

## How to show it

A small stat tile on the employee screen, next to or above the performance warnings section.

```
┌──────────────────────────┐
│  Incentives              │
│  3                       │
└──────────────────────────┘
```

- **Label:** "Incentives". **Value:** the number, large.
- **At `0`:** show `0`, or the text "No incentives yet". Don't hide the tile and don't style it
  as an error.
- **Above `0`:** a positive colour (for example green) works well, to set it apart from the red
  used for warnings.
- **Not tappable.** There are no details behind it, so no chevron, no list, no detail screen.

### Example (React)

```jsx
import { useEffect, useState } from 'react';

function IncentivesTile() {
  const [count, setCount] = useState(null);
  const [failed, setFailed] = useState(false);

  async function load() {
    setFailed(false);
    try {
      const res = await api.get('/employee/incentives'); // adds the Bearer token
      setCount(res.data.data.count);
    } catch {
      setFailed(true);
    }
  }

  useEffect(() => {
    load();
  }, []);

  return (
    <div className="stat">
      <span className="stat-label">Incentives</span>

      {failed ? (
        <button type="button" onClick={load}>Retry</button>
      ) : count === null ? (
        <span className="stat-value">…</span>
      ) : (
        <span className={count > 0 ? 'stat-value positive' : 'stat-value'}>
          {count === 0 ? 'No incentives yet' : count}
        </span>
      )}
    </div>
  );
}
```

`api` stands for whatever HTTP client the app already uses for the other employee endpoints.

---

## When to fetch

There is no push notification when an admin adds or removes an incentive. Fetch the count:

- each time the employee screen opens, and
- optionally when the app comes back to the foreground, or on pull-to-refresh.

It's a single small request, so it can run alongside `GET /employee/attendance/today` and
`GET /employee/performance-warnings` when the screen loads.

---

## Not changing

- No other endpoint changed. Attendance, performance warnings, login and the customer app are
  unaffected by this update.
- The admin side (adding and removing incentives) is in the back-office panel, which is
  server-rendered and needs no frontend work.

**Related, if not done yet:** performance warnings no longer have a limit, and `meta.max` was
removed from `GET /employee/performance-warnings`. Show only `meta.count` there. See
[PERFORMANCE_WARNINGS_UNLIMITED.md](PERFORMANCE_WARNINGS_UNLIMITED.md).
