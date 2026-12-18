# Employee login: UI changes

The backend has a new **Employee** role. Employees sign in to the customer app with the same login
form and the same API calls as customers. But employees are not customers, so every customer
feature (wallet, deposits, trading, withdrawals, status) refuses them.

The app needs to tell the two apart after login and send employees to their own screen instead of
the customer home. What goes on that screen (attendance and performance warnings) is in
[EMPLOYEE_ATTENDANCE_UI.md](EMPLOYEE_ATTENDANCE_UI.md).

Base URL for every endpoint is `{APP_URL}/api`.

---

## Checklist

- [ ] After login, check whether the user is an employee (see [Telling an employee apart](#telling-an-employee-apart))
- [ ] Send employees to an employee screen, not the customer home
- [ ] Don't call any customer endpoint for an employee (no `/status` polling, no wallet fetch, and so on)
- [ ] Do the same check when the app restores a saved session through `GET /auth/me` or a token refresh
- [ ] Handle a `403` from a customer endpoint by sending the user to the employee screen
- [ ] Give the employee screen a logout button that uses the existing logout call
- [ ] Leave the register screen alone: sign-up always creates a customer

---

## What stays the same

Nothing changes in these calls. Employees and customers use them the same way.

| Call | Purpose |
| --- | --- |
| `POST /auth/login` | Sign in with `email` and `password` |
| `GET /auth/me` | Get the signed-in user |
| `POST /auth/refresh` | Get a new token |
| `POST /auth/logout` | Sign out |

The request body, the response shape, the `Authorization: Bearer <token>` header, token expiry and
refresh all work exactly as they do for customers today. The existing login error messages for a
wrong password and for too many attempts also apply to employees.

These public endpoints still work for everyone, signed in or not:

- `GET /settings`
- `GET /popup-questions`

---

## Telling an employee apart

The login, me and refresh responses all include the user's roles. An employee has a role with
`name` set to `"employee"`.

### Login response for an employee

```json
{
  "data": {
    "id": 42,
    "name": "Amit Sharma",
    "email": "amit@example.com",
    "mobile_number": "9876500022",
    "email_verified_at": "2026-10-30T09:15:00+00:00",
    "created_at": "2026-10-30T09:15:00+00:00",
    "roles": [
      { "id": 4, "name": "employee", "label": "Employee" }
    ],
    "permissions": []
  },
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOi...",
  "token_type": "bearer",
  "expires_in": 3600
}
```

A customer's response looks the same, except the role has `"name": "user"`.

### The check

```js
const isEmployee = (user) =>
  user?.roles?.some((role) => role.name === 'employee') ?? false;
```

Check for the employee role and nothing else. Don't decide based on whether the `user` role is
missing. A user who has both roles is treated as an employee by the backend, so this check matches
it.

The `id` and `label` of the role can differ between environments. Always compare on `name`.

---

## Where to run the check

Run it everywhere the app learns who the user is:

1. **Right after `POST /auth/login` succeeds.** Employee: go to the employee screen. Customer: go to
   the customer home as today.
2. **When the app starts with a saved token** and calls `GET /auth/me`.
3. **After `POST /auth/refresh`.** The response includes `data` with roles, so re-check it. An
   admin can change a user's role at any time.

Run the check before the customer home mounts. If the home screen loads first, it will call
`/status`, `/wallet` and other customer endpoints, and each of those returns `403` for an employee.

Suggested routing:

```jsx
function AppRoutes({ user }) {
  if (!user) return <LoginScreen />;
  if (isEmployee(user)) return <EmployeeHome user={user} />;
  return <CustomerHome user={user} />;
}
```

---

## Endpoints employees can't use

These all return `403` for an employee:

| Method | Endpoint |
| --- | --- |
| GET | `/status` |
| GET | `/wallet` |
| GET | `/wallet/transactions` |
| GET | `/payment-qr` |
| GET | `/deposits` |
| POST | `/deposits` |
| GET | `/trading` |
| POST | `/trading/start` |
| GET | `/withdrawals/charges` |
| POST | `/withdrawals/charges/{id}/pay` |
| GET | `/withdrawals` |
| POST | `/withdrawals` |

### The 403 response

```json
{
  "message": "This endpoint is only available to customers."
}
```

This is a `403`, not a `401`. The token is still valid, so **don't log the user out and don't try a
token refresh**. A `401` still means the token is missing or expired and should be handled as today.

If a customer endpoint ever returns this `403`, for example because an admin made the user an
employee mid-session, call `GET /auth/me` again and route from the fresh roles. In an axios-style
interceptor:

```js
api.interceptors.response.use(undefined, async (error) => {
  if (error.response?.status === 403) {
    const { data } = await api.get('/auth/me');
    setUser(data.data); // AppRoutes then switches to the employee screen
  }
  return Promise.reject(error);
});
```

---

## The employee screen

The employee screen has:

- The employee's name and email, from the `data` returned by login or me
- **Check in** and **Check out** buttons, and the attendance history
- Their performance warnings, if any

The attendance and warnings APIs are in [EMPLOYEE_ATTENDANCE_UI.md](EMPLOYEE_ATTENDANCE_UI.md).
- A **Log out** button

It must not call any endpoint from the customer table above.

### Logout

Use the existing logout call:

```http
POST /api/auth/logout
Authorization: Bearer <token>
```

Response:

```json
{ "message": "Logged out." }
```

Then clear the stored token and user, and go back to the login screen, the same as a customer
logout. The old token stops working straight away.

---

## Things to know

- **No employee sign-up.** `POST /auth/register` always creates a customer. Employee accounts are
  created by an admin in the back-office panel by ticking the **Employee** role.
- **Employees can't use the admin panel** at `/admin`. The panel's login page refuses them.
- **Same login screen.** Don't add a separate employee login or a role picker. The backend decides
  the role from the account.
