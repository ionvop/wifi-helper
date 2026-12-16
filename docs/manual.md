# ISP Wi-Fi Helper — User Manual

**Application:** ISP Wi-Fi Helper (PWA)
**Audience:** ISP customers, ISP administrators, system administrators
**Last updated:** 2026-12-15

---

## 1. Roles at a glance

| Role | Who | Interface | What they can do |
|---|---|---|---|
| **ISP Customer** | End subscriber with an ISP-provisioned account | Web browser / installed PWA | Log in, view account and router, view current Wi-Fi name, request SSID/password changes, track request status, view history, install the app |
| **ISP Administrator** | ISP staff managing subscribers | Admin dashboard at `/admin` (web browser) | View dashboard summary, create and manage customer accounts, assign routers, register router parameter mappings, suspend or reactivate accounts, monitor and retry configuration requests, review the audit log |
| **System Administrator** | Hosting / operations staff | Server shell, `.env`, logs | Deploy, configure GenieACS, run queue workers, monitor failures, back up data, maintain security |

> **Important:** The **customer** and **ISP administrator** roles each have their own interface. The administrator dashboard is a separate, role-protected area at `/admin`; it is not part of the customer PWA. Administrator duties can also be performed through Artisan/Tinker and the database as a fallback (see §3).

---

## 2. ISP Customer Manual

### 2.1 Before you start

You need:

- The **username or email address** and **password** issued by your ISP.
- An **active** account. Suspended or inactive accounts cannot sign in.
- A **router assigned** to your account. If none is assigned, the dashboard will tell you to contact your ISP.
- An internet connection. Wi-Fi changes **cannot** be submitted while offline.

Supported: current Chrome, Edge, Safari, and Firefox on Android, iOS, and desktop.

### 2.2 Signing in

1. Open the address your ISP gave you and go to the **Log in** page.
2. Enter your **username or email** in the first field. Either works; the value is trimmed and case-insensitive.
3. Enter your **password**.
4. Select **Log in**.

**What happens next**

- Success → you land on the **Dashboard**.
- Failure → a single generic message appears: *"These credentials do not match our records."* This message is intentionally identical for wrong passwords, unknown accounts, and suspended accounts, so it never reveals whether an account exists.
- Repeated failures are throttled to **5 attempts per minute** per username/IP. Wait a minute and try again.

**Signing out:** select **Log out** in the top-right of any page. Your session is destroyed and you return to the login page.

**Session expiry:** if your session expires or your account is suspended while you are signed in, you are returned to the login page with a notice.

### 2.3 Dashboard

The dashboard is your home page and shows:

| Section | Contents |
|---|---|
| **Account** | Your name and ISP customer ID |
| **Router** | Manufacturer, model, serial number, MAC address, firmware version, management status (Online / Offline / Unknown), and the **current Wi-Fi name (SSID)** |
| **Most recent configuration request** | Requested Wi-Fi name, status, submission time, router model |

From here you can reach **View router details**, **Change Wi-Fi settings**, or **View request status**.

**If no router is assigned**, you'll see *"No router assigned"* with a prompt to contact your ISP. Wi-Fi changes are unavailable until a router is assigned.

**If the current Wi-Fi name can't be read**, you'll see an amber note such as *"The current Wi-Fi name is not available right now."* This usually means your router is offline or unreachable. You can still submit a change request.

### 2.4 Router details

Select **View router details** on the dashboard (or open the router page directly). It repeats the router panel with the same fields — including the router's MAC address — plus your most recent request summary. This page is read-only.

### 2.5 Changing your Wi-Fi name and password

Go to **Wi-Fi settings** in the navigation.

**Step 1 — Review the current name.** The page shows your current Wi-Fi name at the top, if it can be read.

**Step 2 — Enter the new Wi-Fi name (SSID).**

| Rule | Value |
|---|---|
| Required | Yes |
| Minimum length | 1 character |
| Maximum length | 32 characters |
| Allowed characters | Letters, numbers, spaces, dots (`.`), hyphens (`-`), underscores (`_`) |
| Not allowed | Symbols such as `@ # $ % & * ( ) / \ : ; " '` and non-Latin characters |

> Your ISP may apply stricter minimum/maximum lengths or an extra character pattern for your router model. If a value is rejected, check the message shown under the field or contact your ISP.

**Step 3 — Enter the new Wi-Fi password.**

| Rule | Value |
|---|---|
| Required | Yes |
| Length | 8 to 63 characters by default; your ISP may set a different range for your router model |
| Allowed characters | Printable ASCII (letters, numbers, symbols, spaces) |
| Tip | Use **Show** / **Hide** to verify what you typed |

**Step 4 — Confirm the warning.** Tick the checkbox:

> *"I understand that connected devices may be disconnected and will need the new Wi-Fi password."*

This is mandatory. When the change is applied, **every device on your Wi-Fi will drop** and must reconnect with the new password.

**Step 5 — Select Submit Wi-Fi change request.**

You are redirected to the **Request status** page with the message *"Your Wi-Fi change request has been accepted."*

> **One combined configuration.** A single SSID and password apply to all bands (2.4 GHz and 5 GHz). Separate per-band settings are not available in this release.

> **Your password is never stored.** It is held only in encrypted form for a short replay window (about 2 minutes) so the router can be configured, then deleted. It never appears in your history, on screen, or in logs.

### 2.6 Tracking a request

The **Request status** page shows:

- Request ID (e.g. `#42`)
- Status
- Submission time
- Requested Wi-Fi name
- An error message, if the request failed

While the request is **Pending** or **Processing**, the page refreshes automatically every 3 seconds and displays *"We are checking for updates automatically."* A **Pending** request also explains that it is waiting for your router to become available before the update starts. You can leave the page and come back later — the request continues in the background.

**Typical timeline:** submission is usually accepted within seconds. Applying the change to the router normally completes within about a minute. If the router is offline or slow, the request may end as **Timed out** after roughly 60 seconds plus retries.

### 2.7 Configuration history

Select **History** to see all your past requests, newest first, 15 per page.

| Column | Meaning |
|---|---|
| Requested | When you submitted the request |
| Requested Wi-Fi name | The SSID you asked for (select it to open that request) |
| Status | Current status of the request |
| Completed | When the request reached a final state, or `—` if still running |

Passwords are never shown in history.

### 2.8 Account

The **Account** page shows your name and ISP customer number. It is read-only. To change your name, email, username, or password, contact your ISP. The page also links to the **PWA install guide**.

### 2.9 Installing the app (PWA)

Open the **PWA install guide** from your account page, or follow these steps.

**Android (Chrome)**
1. Open the site in Chrome.
2. If an install prompt appears, tap **Install app**.
3. Otherwise open the Chrome menu → **Install app** or **Add to Home screen**.
4. Confirm and launch from your home screen.

**iPhone / iPad (Safari)**
1. Open the site in Safari.
2. Tap the **Share** button.
3. Scroll down and tap **Add to Home Screen**.
4. Confirm the name and tap **Add**.

**Desktop**
- **Chrome / Edge:** browser menu → **Install app** (or **Cast, save, and share** → **Install page as app**).
- **Safari on macOS:** **File** → **Add to Dock**, when available.
- If no install option appears, your browser or connection (HTTPS required) doesn't support installation.

### 2.10 Working offline

- If you lose connection, an amber banner appears: *"You are offline. Wi-Fi changes cannot be submitted until the connection returns."*
- The **Submit** button is blocked while offline.
- Navigating to a page that can't be reached shows an offline page with a **Try again** button.
- When a new version of the app is deployed, an **Update now** banner appears. Select it to reload with the latest version.

### 2.11 Rules and limits

| Rule | Value |
|---|---|
| Requests per rolling 60 minutes | **5 maximum** |
| Cooldown between requests | **10 minutes** |
| Duplicate request | Blocked while an identical SSID request is still in progress |
| Double submission | Blocked — each form submission carries a one-time key |
| Account status required | **Active** only |
| Router support required | Router model must have a registered parameter mapping |
| Router-specific limits | Your ISP may set stricter SSID/password lengths or character patterns for your router model |

### 2.12 Messages you may see

| Message | Meaning | What to do |
|---|---|---|
| *These credentials do not match our records.* | Wrong username/password, unknown account, or suspended account | Re-check your details; contact your ISP if it persists |
| *Too many Wi-Fi change requests. Please try again later.* | You hit the 5-per-hour limit | Wait until older requests age out |
| *Please wait before submitting another Wi-Fi change.* | 10-minute cooldown is active | Wait, then retry |
| *An identical request for this Wi-Fi name is already in progress.* | Same SSID already pending/processing | Wait for it to finish |
| *This request has already been submitted.* | The form was submitted twice | Check **Request status** |
| *This router does not support Wi-Fi configuration yet.* | No parameter mapping registered for your router model | Contact your ISP |
| *A router must be assigned to your account before Wi-Fi settings can be changed.* | No router linked to your account | Contact your ISP |
| *The current Wi-Fi name is not available right now.* | Router offline or unreachable | Check your router's power/connection |
| *We are checking your router. Please try again in a moment.* | The first page load is refreshing router information in the background | Reload the page in a few seconds |
| *The Wi-Fi change took too long. Please try again.* | Router didn't confirm in time | Retry after the cooldown |
| *The Wi-Fi change could not be applied. Please try again.* | Router rejected or failed the change | Retry; contact ISP if repeated |
| *The Wi-Fi change could not be verified. Please try again.* | Router reported success but the SSID didn't match | Retry |
| *The router management service is temporarily unavailable.* | Backend can't reach GenieACS | Wait and retry; report if persistent |
| *Access denied* (403) | You tried to open another customer's router or request | Return to your dashboard |
| *Page expired* (419) | The form sat open too long | Reload and resubmit |

### 2.13 Troubleshooting checklist

1. **Can't log in** → confirm you're using the ISP-issued username/email; wait 1 minute if throttled; ask your ISP to confirm your account is **Active**.
2. **No router shown** → ask your ISP to assign your router.
3. **Wi-Fi name shows as unavailable** → power-cycle the router; it may be offline.
4. **Request stuck on Pending/Processing** → wait ~1 minute; the page refreshes itself. If it ends as Timed out, retry after the cooldown.
5. **Change succeeded but devices still connect with the old name** → reconnect devices manually; some devices cache the old network.
6. **Change succeeded but you can't connect** → you must use the **new** password on every device.
7. **App won't install** → the site must be served over HTTPS; try a different browser.

---

## 3. ISP Administrator Manual

### 3.1 Scope of the role today

The administrator dashboard is available at **`/admin`**. It is a separate, role-protected area and is **not** part of the customer PWA. Administrators sign in through the standard `/login` page with an account whose role is `admin` and are redirected to `/admin`; customer accounts cannot access `/admin`.

The dashboard covers these recurring tasks:

1. Create and maintain customer accounts.
2. Assign routers to customers.
3. Register router parameter mappings (which TR-069/TR-181 parameters hold SSID and password).
4. Suspend or reactivate accounts.
5. Monitor configuration requests across all customers and retry supported failures.
6. Review the administrative audit log.

> **Availability:** The admin dashboard is in scope for this release. If your deployment does not yet have it enabled, use the Artisan/Tinker commands in the following sections as a fallback.

> **One router per customer is assumed.** The dashboard and Wi-Fi settings page both use the customer's most recently created router. Assign exactly one router per customer unless you have verified multi-router behaviour.

### 3.2 Creating a customer account

**Through the dashboard:** open **Customers → Create customer**, complete the fields below, and select **Create**. The action is recorded in the audit log.

**Through Artisan (fallback):** the same fields are required on `users`:

| Field | Notes |
|---|---|
| `name` | Display name shown on the dashboard |
| `email` | Unique; usable as a login identifier |
| `username` | Unique; usable as a login identifier |
| `isp_customer_id` | Shown on the dashboard (e.g. `ISP-00123`) |
| `status` | `active`, `suspended`, or `inactive` — **only `active` can sign in** |
| `password` | Hashed automatically on save |

```bash
php artisan tinker --execute 'App\Models\User::create(["name" => "Jane Cruz", "email" => "jane@example.com", "username" => "jane.cruz", "isp_customer_id" => "ISP-00123", "status" => "active", "password" => "TempPassw0rd!"]);'
```

Then give the customer their username/email and temporary password through your normal secure channel.

### 3.3 Assigning a router

**Through the dashboard:** open **Routers → Assign router**, choose the customer, and complete the fields below. The action is recorded in the audit log.

**Through Artisan (fallback):** the same fields are required on `routers`:

| Field | Notes |
|---|---|
| `user_id` | Owner — enforces server-side ownership on every page |
| `genieacs_device_id` | **Critical.** The GenieACS device identifier used for all reads/writes |
| `serial_number`, `mac_address` | Display / support reference |
| `manufacturer`, `model`, `firmware_version` | Used to look up the parameter mapping — must match exactly |
| `status` | `online`, `offline`, or `unknown` (shown to the customer) |

```bash
php artisan tinker --execute 'App\Models\Router::create(["user_id" => 2, "genieacs_device_id" => "00259E-HG8245H-48575443A1B2C3D4", "serial_number" => "48575443A1B2C3D4", "mac_address" => "00:11:22:33:44:55", "manufacturer" => "Huawei", "model" => "HG8245H", "firmware_version" => "V5R019C10S150", "status" => "online"]);'
```

### 3.4 Registering router parameter mappings

A customer **cannot** submit Wi-Fi changes until an enabled mapping exists for their router's manufacturer + model. Without it they see *"This router does not support Wi-Fi configuration yet."*

**Through the dashboard:** open **Parameter mappings → Create mapping**, complete the fields below, and enable the mapping. The action is recorded in the audit log.

**Through Artisan (fallback):** the same fields are required on `router_parameter_mappings`:

| Field | Notes |
|---|---|
| `manufacturer`, `model` | Must match the router record exactly |
| `firmware_version` | Exact firmware, or `NULL` to act as a fallback for all firmware of that model |
| `data_model` | `TR-098` or `TR-181` (reference only) |
| `ssid_parameter` | Full parameter path for the SSID |
| `password_parameter` | Full parameter path for the passphrase |
| `ssid_min_length`, `ssid_max_length` | Allowed SSID length range (defaults `1`–`32`) |
| `ssid_pattern` | Optional additional regular expression for the SSID (for example `/^[A-Za-z0-9 ._-]+$/`) |
| `password_min_length`, `password_max_length` | Allowed password length range (defaults `8`–`63`) |
| `password_pattern` | Optional additional regular expression for the password |
| `enabled` | Must be `true` |

```bash
php artisan tinker --execute 'App\Models\RouterParameterMapping::create(["manufacturer" => "Huawei", "model" => "HG8245H", "firmware_version" => null, "data_model" => "TR-098", "ssid_parameter" => "InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.SSID", "password_parameter" => "InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.PreSharedKey.1.KeyPassphrase", "ssid_min_length" => 1, "ssid_max_length" => 32, "ssid_pattern" => null, "password_min_length" => 8, "password_max_length" => 63, "password_pattern" => null, "enabled" => true]);'
```

**Resolution order:** exact firmware match first, then the `NULL`-firmware fallback, then the newest record. Register a `NULL` fallback per model so firmware upgrades don't break customers.

**Validation restrictions:** the mapping's length ranges and optional patterns are applied in addition to the base SSID/password rules. Defaults preserve the standard 1–32 character SSID and 8–63 character password ranges.

### 3.5 Suspending and reactivating accounts

**Through the dashboard:** open **Customers**, select the customer, and choose **Suspend** or **Reactivate**. The action is recorded in the audit log.

**Through Artisan (fallback):**

```bash
# Suspend
php artisan tinker --execute 'App\Models\User::where("username", "jane.cruz")->update(["status" => "suspended"]);'

# Reactivate
php artisan tinker --execute 'App\Models\User::where("username", "jane.cruz")->update(["status" => "active"]);'
```

**Effect:** a suspended/inactive customer is signed out on their next page load and returned to the login page with a notice. They cannot sign back in until reactivated. Their existing requests and history are preserved.

### 3.6 Monitoring and retrying requests

Open **Requests** in the admin dashboard to see configuration requests across all customers. You can filter by status, customer, router, and date.

Each row shows the request ID, customer, router, requested Wi-Fi name, status, submission time, completion time, and attempts. Select a request to see its details and customer-safe error message.

**Retrying a failed request:** select **Retry** on a failed or timed-out request that supports retry. The retry uses the same background queue, idempotency rules, retry budget, and status transitions as a customer submission. Retries are recorded in the audit log.

> Wi-Fi passwords are never displayed in the admin dashboard, request details, or audit log.

### 3.7 Handling customer escalations

| Customer says | Check | Action |
|---|---|---|
| "I can't log in" | **Customers** → account status | Set to **Active** if suspended/inactive |
| "I have no router" | **Routers** → customer assignment | Assign a router |
| "It says my router isn't supported" | **Parameter mappings** for that manufacturer/model | Register an enabled mapping |
| "My request keeps failing" | **Requests** → request details and error message | Verify `genieacs_device_id`, router online status, and parameter paths |
| "My request timed out" | **Requests** → submitted/completed time and attempts | Confirm the router is reachable in GenieACS; retry or ask them to retry |
| "I can't submit — too many requests" | **Requests** → count in the last 60 minutes | Explain the 5/hour limit and 10-minute cooldown |

Useful read-only query:

```bash
php artisan tinker --execute 'dump(App\Models\WifiChangeRequest::with("router")->latest("id")->limit(10)->get(["id","user_id","requested_ssid","status","error_message","submitted_at"])->toArray());'
```

### 3.8 Administrator checklist

- [ ] Administrator account has `role = admin`
- [ ] Account created with unique `username` and `email`, `status = active`
- [ ] Router assigned with a valid `genieacs_device_id`
- [ ] Router `manufacturer` / `model` / `firmware_version` match a mapping
- [ ] Enabled parameter mapping exists (exact firmware or `NULL` fallback)
- [ ] Customer told their login identifier and temporary password
- [ ] Customer told that all devices will disconnect when the Wi-Fi changes
- [ ] Audit log reviewed for recent administrative changes

---

## 4. System Administrator / Operations Manual

### 4.1 Environment configuration

| Variable | Purpose | Default |
|---|---|---|
| `APP_ENV` | Set to `production` in production | `local` |
| `APP_DEBUG` | Must be `false` in production | `true` |
| `APP_URL` | Public base URL | `http://localhost` |
| `APP_NAME` | Shown in the header and page titles | `Laravel` |
| `FORCE_HTTPS` | Forces HTTPS URLs in production | `false` |
| `DB_CONNECTION` | Database driver | `sqlite` |
| `QUEUE_CONNECTION` | Must be `database` for background jobs | `database` |
| `GENIEACS_DRIVER` | `mock` or `api` | `mock` |
| `GENIEACS_BASE_URL` | GenieACS NBI host | `http://127.0.0.1` |
| `GENIEACS_NBI_PORT` | NBI port | `7557` |
| `GENIEACS_USERNAME` / `GENIEACS_PASSWORD` | NBI credentials (server-side only) | — |
| `GENIEACS_HTTP_TIMEOUT_SECONDS` | GenieACS HTTP response timeout | `60` |
| `GENIEACS_JOB_TIMEOUT_SECONDS` | Queue job timeout; must exceed the HTTP timeout | `70` |
| `GENIEACS_UNIQUE_FOR_SECONDS` | Maximum uniqueness window for queued jobs | `300` |
| `GENIEACS_TASK_TIMEOUT_SECONDS` | Per-task timeout used to derive the monitor deadline | `60` |
| `GENIEACS_ONLINE_THRESHOLD_SECONDS` | How recently a device must have informed to be considered online | `300` |
| `GENIEACS_ROUTER_INFO_CACHE_SECONDS` | How long router information is considered fresh before a background refresh | `60` |
| `GENIEACS_RETRY_COUNT` | Retries after the first attempt | `3` |
| `GENIEACS_RETRY_INTERVALS_SECONDS` | Comma-separated retry backoff | `10,30,60` |
| `GENIEACS_PASSWORD_REPLAY_TTL_SECONDS` | Encrypted password retention window | `120` |
| `GENIEACS_STALE_PENDING_TIMEOUT_SECONDS` | Age at which a `Pending` request is swept to `Timed out` | Retry budget (`100` with defaults) |
| `BACKUP_RETENTION_DAYS` | Days of database backups to keep | `7` |
| `TRUSTED_PROXIES` | Comma-separated proxy IPs | — |

> Administrator accounts are ordinary `users` rows with `role = admin`. Provision the first administrator through a one-time Artisan command, then use the admin dashboard for subsequent accounts.

> **Never** expose GenieACS credentials to the browser. They are read only from server-side config.

### 4.2 Queue workers (required)

Wi-Fi changes are processed asynchronously. **Without a running worker, every request stays Pending forever.**

```bash
php artisan queue:work --tries=4 --timeout=70
```

Run this under a process supervisor (systemd, Supervisor, Laravel Cloud worker) and restart it on deploy. Two jobs are involved:

- `ApplyWifiConfiguration` — submits the change to GenieACS, moves the request to **Processing**.
- `MonitorGenieAcsTask` — polls the task, verifies the SSID, then marks **Successful**, **Failed**, or **Timed out**.

Retry backoff is 10s, 30s, 60s, owned by the queue's `$tries` and `$backoff`. The task deadline is derived from that retry budget, so all configured retries are reachable. Both jobs are unique per request, with a finite uniqueness window (`GENIEACS_UNIQUE_FOR_SECONDS`). The job timeout (`GENIEACS_JOB_TIMEOUT_SECONDS`, default 70s) exceeds the HTTP timeout so a job is never killed while an NBI request is still in flight.

A scheduled sweeper also runs every minute. It marks `Pending` requests older than `GENIEACS_STALE_PENDING_TIMEOUT_SECONDS` as **Timed out**, so a request cannot remain Pending forever when the worker never starts. Run the standard Laravel scheduler alongside the queue worker:

```bash
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

### 4.3 Switching from mock to real GenieACS

1. Set `GENIEACS_DRIVER=api` plus base URL, port, and credentials.
2. Verify NBI connectivity **from the application server**, not a browser.
3. Confirm each supported router model has an enabled parameter mapping.
4. Test with a physical router: SSID-only, password-only, then combined.
5. Test offline router, task failure, and timeout paths.
6. Keep `mock` mode working for CI.

### 4.4 Monitoring and logs

- **Failed jobs:** `php artisan queue:failed` — inspect and retry with `php artisan queue:retry all`.
- **Application logs:** `storage/logs/laravel.log`. GenieACS failures log only allow-listed technical context plus exception type and a request ID — never SSIDs or passwords.
- **Request IDs:** every exception context includes a `request_id` (from `X-Request-ID` or a generated UUID). Jobs capture the request ID at dispatch time and pass it from the submission job to the monitor job, so queued failure logs also contain a non-null ID. Ask customers for the time of failure to correlate.
- **Health check:** `GET /up`.

### 4.5 Backups

The database holds accounts, routers, mappings, and request history. Back it up with the scheduled Artisan command:

```bash
php artisan db:backup
```

The command copies the configured SQLite database to `storage/app/backups` with a timestamped filename, prunes backups older than `BACKUP_RETENTION_DAYS` (default 7), and logs the result. It is scheduled daily in `bootstrap/app.php`; run the Laravel scheduler alongside the queue worker. Non-SQLite connections fail with a clear message rather than copying an invalid file.

**Restore procedure**

1. Stop the queue worker and web server.
2. Copy the chosen `storage/app/backups/backup-*.sqlite` file over the configured database path.
3. Restart the queue worker and web server.
4. Verify with `php artisan migrate:status` and a read-only query.

Also back up `storage/` (logs and uploaded assets) according to your hosting provider's policy.

### 4.6 Security posture (already enforced)

- Session auth with regeneration on login and invalidation on logout.
- Login throttling: 5 attempts/minute per identity + IP.
- Wi-Fi submission throttling: 10 requests/minute per user + IP, plus the 5-per-hour and 10-minute business rules.
- CSRF protection on all state-changing routes (missing token → 419).
- Security headers: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, and HSTS in production.
- `Cache-Control: no-store` on all authenticated responses.
- Service worker caches **static assets only** — never authenticated HTML or JSON.
- Wi-Fi passwords are never stored in plaintext, never logged, and never returned to the browser.
- Administrator routes (`/admin/*`) require `role = admin`; customer accounts receive 403.
- Administrative actions are recorded in the audit log without Wi-Fi passwords or GenieACS credentials.

### 4.7 Frontend build and PWA assets

```bash
npm run build
```

Run after any Blade, CSS, JS, or PWA asset change. If a page fails with *"Unable to locate file in Vite manifest"*, the build is stale.

PWA assets live in `public/`: `manifest.json`, `service-worker.js`, `offline.html`, `icons/icon-192.png`, `icons/icon-512.png`, `icons/icon-192-maskable.png`, and `icons/icon-512-maskable.png`. The manifest declares separate `any` and `maskable` icon purposes; the maskable icons include safe-zone padding. Installation requires **HTTPS** (or localhost).

### 4.8 Verification commands

```bash
php artisan test --compact
vendor/bin/pint --dirty --format agent
vendor/bin/phpstan analyse --memory-limit=1G
npm run build
php artisan route:list --except-vendor
```

### 4.9 Demo / staging data

```bash
php artisan migrate:fresh --seed
```

Creates a demo customer: **username** `demo-customer`, **email** `test@example.com`, **password** `password`, with one router and three historical requests, using the mock GenieACS driver.

> **Production guard:** `DatabaseSeeder` refuses to run when `APP_ENV=production` and prints a warning instead of creating the known demo credentials. Seed demo data only in local, staging, or testing environments.

To exercise the administrator dashboard, create an administrator account with `php artisan admin:create` (or set `role = admin` on an existing user).

> The public landing page at `/` is still the framework default. Share the **`/login`** URL with customers.

### 4.10 Manual PWA device-testing checklist

Automated tests cover the manifest, icons, service worker registration, offline page, and sensitive-cache exclusions. The following checks must be performed manually on real devices and recorded in the roadmap acceptance section.

| # | Check | Chrome Android | Safari iOS | Chrome desktop | Edge desktop | Safari macOS |
|---:|---|---|---|---|---|---|
| 1 | Install prompt or browser install option appears | ☐ | ☐ | ☐ | ☐ | ☐ |
| 2 | App launches in standalone mode (no browser chrome) | ☐ | ☐ | ☐ | ☐ | ☐ |
| 3 | Service worker registers and the app loads offline | ☐ | ☐ | ☐ | ☐ | ☐ |
| 4 | Offline page appears for an unreachable navigation | ☐ | ☐ | ☐ | ☐ | ☐ |
| 5 | Wi-Fi submission is blocked while offline | ☐ | ☐ | ☐ | ☐ | ☐ |
| 6 | Update prompt appears after a new deployment and reloads | ☐ | ☐ | ☐ | ☐ | ☐ |
| 7 | Layout is usable at mobile and desktop widths | ☐ | ☐ | ☐ | ☐ | ☐ |
| 8 | Session persists across app restarts | ☐ | ☐ | ☐ | ☐ | ☐ |

Record the date, browser version, device, and any failures for each row. A failed row must be fixed or explicitly waived by the client before final acceptance.

---

## 5. Appendix

### A. Status glossary

**Request status**

| Status | Meaning | Final? |
|---|---|---|
| Pending | Accepted; waiting for the router to become available and the worker to submit it | No |
| Processing | Submitted to GenieACS; awaiting router confirmation | No |
| Successful | Router confirmed the new SSID | Yes |
| Failed | Router rejected the change or submission failed | Yes |
| Timed out | No confirmation within the timeout/retry budget | Yes |

**Router status:** `Online`, `Offline`, `Unknown` — displayed to the customer as management status.

**Account status:** `Active` (can sign in and change Wi-Fi), `Suspended`, `Inactive` (cannot sign in).

**User role:** `customer` (customer interface) or `admin` (administrator interface). Administrator accounts do not access customer-only pages.

### B. Request lifecycle

```mermaid
stateDiagram-v2
    [*] --> Pending: Customer submits form
    Pending --> Processing: GenieACS accepts task
    Pending --> Failed: Submission error
    Processing --> Successful: SSID verified on router
    Processing --> Failed: Router reports failure
    Processing --> TimedOut: Timeout / retries exhausted
    Successful --> [*]
    Failed --> [*]
    TimedOut --> [*]
```

### C. Route map

| Path | Name | Access |
|---|---|---|
| `/` | `home` | Public; redirects to `/dashboard` |
| `/login` | `login` | Public (throttled) |
| `/logout` | `logout` | Authenticated |
| `/dashboard` | `dashboard` | Active customer |
| `/routers/{router}` | `router.show` | Owner only |
| `/wifi/settings` | `wifi.settings` | Active customer |
| `/wifi/requests/{id?}` | `wifi.requests.status` | Owner only |
| `/wifi/history` | `wifi.requests.history` | Active customer |
| `/account` | `account.show` | Active customer |
| `/pwa/install` | `pwa.install` | Active customer |
| `/admin` | `admin.dashboard` | Administrator only |
| `/admin/customers` | `admin.customers.index` | Administrator only |
| `/admin/customers` | `admin.customers.store` | Administrator only |
| `/admin/customers/create` | `admin.customers.create` | Administrator only |
| `/admin/customers/{user}` | `admin.customers.update` | Administrator only |
| `/admin/customers/{user}/edit` | `admin.customers.edit` | Administrator only |
| `/admin/customers/{user}/status` | `admin.customers.status` | Administrator only |
| `/admin/customers/{user}/password` | `admin.customers.password` | Administrator only |
| `/admin/routers` | `admin.routers.index` | Administrator only |
| `/admin/routers` | `admin.routers.store` | Administrator only |
| `/admin/routers/create` | `admin.routers.create` | Administrator only |
| `/admin/routers/{router}` | `admin.routers.update` | Administrator only |
| `/admin/routers/{router}/edit` | `admin.routers.edit` | Administrator only |
| `/admin/parameter-mappings` | `admin.mappings.index` | Administrator only |
| `/admin/parameter-mappings` | `admin.mappings.store` | Administrator only |
| `/admin/parameter-mappings/create` | `admin.mappings.create` | Administrator only |
| `/admin/parameter-mappings/{mapping}` | `admin.mappings.update` | Administrator only |
| `/admin/parameter-mappings/{mapping}/edit` | `admin.mappings.edit` | Administrator only |
| `/admin/parameter-mappings/{mapping}/toggle` | `admin.mappings.toggle` | Administrator only |
| `/admin/requests` | `admin.requests.index` | Administrator only |
| `/admin/requests/{wifiChangeRequest}` | `admin.requests.show` | Administrator only |
| `/admin/requests/{wifiChangeRequest}/retry` | `admin.requests.retry` | Administrator only |
| `/admin/audit-logs` | `admin.audit-logs.index` | Administrator only |
| `/up` | health check | Public |

Administrator routes are protected by `auth`, `EnsureActiveAccount`, and `EnsureAdmin`; customer accounts receive 403.

PWA assets (`/manifest.json`, `/service-worker.js`, `/offline.html`, `/icons/*`) are served directly from `public/` by the web server, not by Laravel routes.

### D. Data model quick reference

| Table | Purpose | Key fields |
|---|---|---|
| `users` | Customer and administrator accounts | `username`, `email`, `isp_customer_id`, `role`, `status`, `password` |
| `routers` | Assigned CPE | `user_id`, `genieacs_device_id`, `manufacturer`, `model`, `firmware_version`, `status` |
| `router_parameter_mappings` | SSID/password parameter paths and validation restrictions per model | `manufacturer`, `model`, `firmware_version`, `ssid_parameter`, `password_parameter`, `ssid_min_length`, `ssid_max_length`, `ssid_pattern`, `password_min_length`, `password_max_length`, `password_pattern`, `enabled` |
| `wifi_change_requests` | Request history and state | `user_id`, `router_id`, `requested_ssid`, `status`, `error_message`, `attempts`, `submitted_at`, `completed_at` |
| `admin_audit_logs` | Administrative action history | `admin_user_id`, `action`, `auditable_type`, `auditable_id`, `changes`, `ip_address`, `created_at` |