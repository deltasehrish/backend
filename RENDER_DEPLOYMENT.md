# 🚀 Deploying Delta Global Backend to Render

This guide outlines how to deploy the **Delta Global Laravel 12 API Backend** to [Render.com](https://render.com) using Docker.

---

## 📦 1. Push Code to GitHub

Your local workspace is already configured with git pointing to your GitHub repository:
- **Repository URL**: `https://github.com/Deltaglobal123/backend.git`

To stage, commit, and push your backend code:

```bash
git add .
git commit -m "Configure production Dockerfile and Render deployment setup"
git push -u origin main
```

*(If you ever need to force push or set a new branch name, use `git push -u origin main --force`)*.

---

## 🌐 2. Deploy on Render (Step-by-Step)

### Option A: Web Service (Recommended)

1. Log in to your [Render Dashboard](https://dashboard.render.com/).
2. Click **New +** → **Web Service**.
3. Select **Build and deploy from a Git repository** and connect your GitHub account (`deltaglobal123`).
4. Select the repository **`backend`** (or `Deltaglobal123/backend`).
5. Configure the following settings:
   - **Name**: `deltaglobal-backend` (or your preferred name)
   - **Region**: Select closest to your users (e.g. *Singapore* or *Frankfurt*)
   - **Branch**: `main`
   - **Root Directory**: *(leave blank if root is the backend)*
   - **Runtime**: `Docker`
   - **Instance Type**: `Free` (or `Starter`)
6. Scroll down to **Environment Variables** (see Section 3 below).
7. Click **Create Web Service**.

---

### Option B: Render Blueprint (`render.yaml`)

1. Go to [Render Dashboard](https://dashboard.render.com/).
2. Click **New +** → **Blueprint**.
3. Connect your repository `Deltaglobal123/backend`.
4. Render will automatically detect `render.yaml` and configure the service.
5. Fill in the missing environment variables when prompted.

---

## 🔑 3. Required Environment Variables on Render

In the Render Web Service settings, go to the **Environment** tab and add the following keys:

| Key | Example Value | Description |
| :--- | :--- | :--- |
| `APP_NAME` | `Delta Global` | Application Name |
| `APP_ENV` | `production` | Environment |
| `APP_DEBUG` | `false` | Disable debug mode for production |
| `APP_KEY` | `base64:2JC7vu8CyH+nmS+JyRkoRk2rLQ/wtr+E4J8hM31cQPk=` | Laravel Encryption Key |
| `APP_URL` | `https://deltaglobal-backend.onrender.com` | Your Render Service URL |
| `LOG_CHANNEL` | `stderr` | Routes logs directly to Render log viewer |
| `LOG_LEVEL` | `info` | Logging verbosity |
| `RUN_MIGRATIONS` | `true` | Runs `php artisan migrate --force` automatically on startup |
| `DB_CONNECTION` | `mysql` *(or `pgsql`)* | Database driver |
| `DB_HOST` | `your-db-host.com` | Cloud MySQL or PostgreSQL Host |
| `DB_PORT` | `3306` *(or `5432` for pgsql)* | Database Port |
| `DB_DATABASE` | `deltaglobal` | Database Name |
| `DB_USERNAME` | `your_db_user` | Database Username |
| `DB_PASSWORD` | `your_db_password` | Database Password |
| `JWT_SECRET` | `hTY33CXIoJCKyH3b05vrS3nyx5oFfcDPl1VWRvVCRT8UB8WirIx82Vb41NQU6ySi` | JWT Signing Secret |
| `JWT_ALGO` | `HS256` | JWT Algorithm |
| `FRONTEND_URL` | `*` *(or `https://your-frontend.vercel.app`)* | Allowed CORS origin(s) |
| `UPLOAD_DISK` | `cloudinary` | **Required.** Where uploads are written — see below |
| `CLOUDINARY_URL` | `cloudinary://<key>:<secret>@<cloud-name>` | Copied whole from the Cloudinary dashboard |

> 💡 **Tip for Generating New Keys**:
> - Generate a new `APP_KEY`: `php artisan key:generate --show`
> - Generate a new `JWT_SECRET`: `php artisan jwt:secret --show`

---

## 📦 Uploads must not use the container filesystem

Render's filesystem is **ephemeral**. Only files baked into the Docker image survive; anything
written at runtime is destroyed when the container stops. That happens on every deploy, every
restart, and — on the free plan — every time the service spins down after ~15 minutes idle.

So a QR code or deposit screenshot uploaded through the admin panel displays fine for a few minutes,
then 404s forever, while the database row still points at the dead path.

Setting `UPLOAD_DISK=cloudinary` sends both upload paths (`payment-qr/`, `deposit-proof/`) to
Cloudinary instead, via `cloudinary-labs/cloudinary-laravel`. Files then live outside the container
and survive every deploy and restart.

### Setup

1. Create a Cloudinary account and open the dashboard.
2. Copy the **API environment variable** — it looks like
   `cloudinary://123456789012345:abcdefGHIJKLmnop@your-cloud-name` and carries the cloud name, API
   key and API secret in one string.
3. In Render → **Environment**, set `UPLOAD_DISK=cloudinary` and paste the string into
   `CLOUDINARY_URL`.
4. Redeploy, then re-upload the payment QR through the admin panel.

Nothing else needs configuring — uploads are public by default on Cloudinary, so there is no bucket
policy or public-access setting to get wrong.

### A note on delivery URLs

Image URLs are assembled **locally** by [`App\Support\Uploads`](app/Support/Uploads.php), not read
back from Cloudinary.

This matters. The storage adapter's own `url()` resolves each address through Cloudinary's **Admin
API**, which is rate limited. The payment QR is read on every customer deposit page load and twelve
at a time on the admin QR listing, so using it would spend the Admin API quota on page views and
start failing under normal traffic. Cloudinary delivery URLs are deterministic
(`https://res.cloudinary.com/<cloud>/image/upload/<path>`), so the SDK builds them with no network
call at all.

If you ever add a non-image upload, revisit that helper — it assumes `resource_type=image`, which
holds because both upload paths validate down to `png,jpg,jpeg,webp`.

### Local development

Leave `UPLOAD_DISK` unset locally. It defaults to `public`, which uses `storage/app/public` and the
`storage:link` symlink exactly as before, so no Cloudinary account is needed to work on the app.

---

## 🗄️ 4. Database Setup

Render provides managed **PostgreSQL** natively, or you can connect an external cloud MySQL provider (such as [Aiven](https://aiven.io), [Supabase](https://supabase.com), [PlanetScale](https://planetscale.com), [TiDB Cloud](https://tidbcloud.com), or [Hostinger MySQL Remote]).

### If using PostgreSQL:
- Set `DB_CONNECTION=pgsql`
- Set `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`

### If using MySQL:
- Set `DB_CONNECTION=mysql`
- Set `DB_HOST`, `DB_PORT=3306`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`

---

## 🩺 5. Health Check & Verification

Once deployed, you can verify your service status:
- **Health Check Endpoint**: `https://<your-service>.onrender.com/up` (returns HTTP 200 OK)
- **API Base Endpoint**: `https://<your-service>.onrender.com/api/...`

---

## 🛠️ 6. Running Commands via Render Shell

Render provides a **Shell** tab in your Web Service dashboard. You can run Artisan commands anytime:
```bash
# Run migrations manually
php artisan migrate --force

# Seed database with initial roles/admin
php artisan db:seed --force

# Clear cache if needed
php artisan optimize:clear
```

---

## 😴 7. Keeping the Free Instance Awake

Free web services spin down after **~15 minutes without inbound traffic**. The next visitor then
waits 30–60 seconds while the container cold-starts. Render's own health check does not count as
traffic, and the app cannot ping itself (once asleep, nothing is running). The fix is an **outside**
service that requests the app more often than every 15 minutes.

`/up` is Laravel's built-in health route: it boots the framework and returns 200 without touching
the database, so pinging it is cheap.

There is also a `/health` route (registered in `bootstrap/app.php`) that returns
`{"status":"ok","message":"...","timestamp":"..."}`. Like `/up`, it needs no login, opens no session
and touches no database. Either URL works for a pinger.

### GitHub Actions (`.github/workflows/keep-alive.yml`)

The **Laravel Application Health Check** workflow requests `/health` every 10 minutes (UTC) and
fails the run on anything but HTTP 200, so GitHub emails you when the app is down.

1. **Settings → Secrets and variables → Actions → Variables → New repository variable**:
   `RENDER_APP_URL` = `https://deltaglobal-backend.onrender.com` (no `/health`, and the Render URL,
   not the Vercel domain). If unset, the workflow falls back to that same URL.
2. Push the workflow to `main`. Scheduled workflows only run from the default branch.
3. **Actions → Laravel Application Health Check → Run workflow** to test it, and expect
   `HTTP Status: 200`.

It retries for about a minute, because a sleeping instance takes 30–60 s to start and Render answers
extra requests with `429 hibernate-rate-limited` while it wakes.

Two caveats:

- **Actions minutes.** This repository is private, and GitHub bills every run as a full minute.
  Every 10 minutes is ~4,400 runs a month against 2,000 free minutes, so the allowance runs out
  around mid-month and *all* workflows stop until it resets. To avoid that, make the repo public
  (unlimited minutes), pay for minutes, or use the external monitor below and comment out the
  `schedule:` block.
- **GitHub's scheduler is best-effort.** Runs can start late or be skipped under load, so an
  occasional spin-down can still slip through.

### Alternative: UptimeRobot (free, no Actions minutes)

1. Sign up at [uptimerobot.com](https://uptimerobot.com) (free plan: 50 monitors, 5-minute interval).
2. **Add New Monitor**
   - Monitor type: **HTTP(s)**
   - URL: `https://deltaglobal-backend.onrender.com/health`
   - Monitoring interval: **5 minutes**
3. Add your email as an alert contact. You now also get an email whenever the backend goes down.

Alternative with the same setup: [cron-job.org](https://cron-job.org). Create a cron job for the
same URL, run every 10 minutes, and raise the request timeout to the maximum so a cold start doesn't
count as a failure.

### Limits to know

- **750 free instance hours per month, shared across the workspace.** One service awake 24/7 uses
  ~730–744 hours, so this works only if it's the *only* free web service kept awake. A second
  always-awake free service will exhaust the hours and both get suspended until the next month.
- Every deploy or restart still cold-starts once. Pinging only avoids the *idle* spin-down.
- Render may change its free-tier policy. If spin-downs must never happen, the paid **Starter**
  plan removes them entirely.
