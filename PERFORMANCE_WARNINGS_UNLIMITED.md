# Performance warnings: no limit per employee

## What changed

An admin used to be able to give an employee at most **3** performance warnings. That limit has
been removed: an admin can now issue **any number** of warnings to an employee.

There is no setting for a maximum. Removing a warning issued by mistake still works as before.

## API changes

### `GET /api/employee/performance-warnings`

`meta.max` has been **removed** from the response. Everything else is unchanged.

Before:

```json
{
  "data": [
    { "id": 5, "reason": "Late to work three days in a row.", "issued_at": "2026-10-28T06:15:00+00:00" },
    { "id": 9, "reason": "Missed the weekly target.", "issued_at": "2026-10-30T07:40:00+00:00" }
  ],
  "meta": { "count": 2, "max": 3 }
}
```

Now:

```json
{
  "data": [
    { "id": 5, "reason": "Late to work three days in a row.", "issued_at": "2026-10-28T06:15:00+00:00" },
    { "id": 9, "reason": "Missed the weekly target.", "issued_at": "2026-10-30T07:40:00+00:00" }
  ],
  "meta": { "count": 2 }
}
```

| Field | Notes |
| --- | --- |
| `data[].id` | Use as the list `key` |
| `data[].reason` | Written by the admin. Plain text, may contain line breaks (`white-space: pre-line`) |
| `data[].issued_at` | When it was issued, UTC |
| `meta.count` | How many warnings the employee has |
| ~~`meta.max`~~ | **Removed.** Reading it now gives `undefined` |

No other endpoint changed.

## What the employee app needs to change

1. **Stop using `meta.max`.** Show only the count, for example "Performance warnings (2)". Anything
   like "2 of 3" or "`{meta.count} of {meta.max}`" will now show "2 of undefined".
2. **Remove any "limit reached" state**, such as a red badge or message when
   `meta.count === meta.max`.
3. **Allow for a long list.** An employee can now have many warnings, so make the section scroll,
   or show the latest few with a "Show all".
4. **Keep numbering by position**, not by `id`: the list is oldest first, so the first entry is
   "Performance warning 1". Ids can have gaps because an admin can remove a warning.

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

## Admin panel changes

The admin panel is rendered by the backend, so these are already done and need no frontend work.

- **Employees list:** the warnings column shows just the count ("4") instead of "4 / 3". It is red
  when the employee has at least one warning.
- **Employee page (Employees → View):**
  - The badge on the **Performance warnings** card shows just the count.
  - The **Issue warning** form is always shown. Its label reads "Issue warning 7" rather than
    "Issue warning 4 of 3".
  - The "This employee has the maximum of 3 warnings" message is gone.

Issuing warnings still needs the `employees.warnings.manage` permission. A role with only
`employees.view` can see warnings but not issue or remove them.

## Backend implementation

| File | Change |
| --- | --- |
| `app/Models/PerformanceWarning.php` | Removed the `MAX_PER_EMPLOYEE = 3` constant. |
| `app/Http/Controllers/Admin/PerformanceWarningController.php` | `store` no longer counts existing warnings or refuses at the limit; the row lock and transaction that guarded the count are gone. |
| `app/Http/Controllers/Api/PerformanceWarningController.php` | `meta.max` removed from the response. |
| `app/Http/Controllers/Admin/EmployeeController.php` | No longer passes `maxWarnings` to the view. |
| `resources/views/employees/index.blade.php` | Count shown without "/ 3". |
| `resources/views/employees/show.blade.php` | Count shown without "/ 3"; form always shown; limit message removed. |
| `routes/web.php`, `routes/api.php` | Comments updated. |
| `EMPLOYEE_ATTENDANCE_UI.md` | Performance warnings section updated for the app. |
| `tests/Feature/EmployeeAdminTest.php` | "No more than three" test replaced by one that issues 6 warnings and checks the form offers a 7th. |
| `tests/Feature/Api/EmployeeAttendanceApiTest.php` | Checks `meta.max` is no longer in the response. |

No database migration is needed. Existing warnings are unchanged.

Tests: `php artisan test tests/Feature/EmployeeAdminTest.php tests/Feature/Api/EmployeeAttendanceApiTest.php`
passes.
