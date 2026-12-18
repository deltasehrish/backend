# Employee incentives (count only)

## What it is

An admin can now give an employee **incentives**. An incentive has no amount, no reason and no
other details: it is a **count only**. There is no limit. The employee can see their count in the
app but cannot change it.

## Admin panel

The admin panel is rendered by the backend, so this is already done and needs no frontend work.

- **Employees list:** a new **Incentives** column shows each employee's count (green when above 0).
- **Employee page (Employees → View):** a new **Incentives** card shows the count, with:
  - **Add incentive**: adds 1 to the count.
  - **Remove one**: takes 1 off, for one added by mistake. It removes the most recently added
    incentive, after a confirm prompt. Shown only when the count is above 0.

Adding and removing incentives needs the new permission **`employees.incentives.manage`**
("Give incentives", in the Employees group under Roles). The admin role gets it automatically. Any
other role (for example Manager) can see the count with `employees.view` but doesn't get the
buttons until the permission is granted to it on the Roles page.

## API (employee app)

### `GET /api/employee/incentives` (new)

Bearer token of an **employee**. A customer token gets `403`, no token gets `401`, the same as the
other `/api/employee/*` endpoints.

```json
{
  "data": {
    "count": 3
  }
}
```

| Field | Notes |
| --- | --- |
| `data.count` | How many incentives the employee has. `0` when none. It can go down if an admin removes one. |

No existing endpoint changed.

### What the app needs to add

1. Call `GET /api/employee/incentives` when the employee screen opens (there's no push
   notification).
2. Show the number, for example a stat tile "Incentives: 3". At `0`, show `0` or
   "No incentives yet".
3. There is nothing to list or open: individual incentives have no details.

```jsx
function IncentivesTile({ count }) {
  return (
    <div className="stat">
      <span className="stat-label">Incentives</span>
      <span className="stat-value">{count}</span>
    </div>
  );
}
```

The full employee app guide, [EMPLOYEE_ATTENDANCE_UI.md](EMPLOYEE_ATTENDANCE_UI.md), has a new
"3. Incentives" section with the same details.

## Backend implementation

| File | Change |
| --- | --- |
| `database/migrations/2026_10_31_000000_create_employee_incentives_table.php` | New `employee_incentives` table: `id`, `user_id`, `issued_by` (admin, null if that account is deleted), timestamps. One row per incentive; the count is the number of rows. |
| `app/Models/EmployeeIncentive.php` | New model with `user()` and `issuer()` relations. |
| `app/Models/User.php` | New `incentives()` relation. |
| `app/Models/Permission.php`, `database/seeders/PermissionSeeder.php` | New `employees.incentives.manage` permission. Also fixed the warnings permission description, which still said "up to 3". |
| `app/Http/Controllers/Admin/EmployeeIncentiveController.php` | `store` adds one; `destroy` removes the latest. Both return 404 for a user who isn't an employee. |
| `app/Http/Controllers/Api/EmployeeIncentiveController.php` | Returns the signed-in employee's count. |
| `app/Http/Controllers/Admin/EmployeeController.php` | Loads the incentive count for the list and the employee page. |
| `resources/views/employees/index.blade.php` | New Incentives column. |
| `resources/views/employees/show.blade.php` | New Incentives card with Add and Remove buttons. |
| `routes/web.php` | `POST employees/{user}/incentives` and `DELETE employees/{user}/incentives`. |
| `routes/api.php` | `GET /api/employee/incentives`. |
| `tests/Feature/EmployeeAdminTest.php`, `tests/Feature/Api/EmployeeAttendanceApiTest.php` | Tests for adding, removing, permissions and the API. |

### Deploying

Run the migration and the permission seeder:

```bash
php artisan migrate
php artisan db:seed --class=PermissionSeeder
```

The Docker entrypoint already runs both on start. Until the seeder has run, the admin won't see
the Add incentive button.

Tests: `php artisan test tests/Feature/EmployeeAdminTest.php tests/Feature/Api/EmployeeAttendanceApiTest.php`
passes.
