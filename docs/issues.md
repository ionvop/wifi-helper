# 1. Missing / partially-implemented SRS requirements

> **Scope update (2026-12-15):** The ISP administrator dashboard is now in scope. See `docs/proposal.md` §3.9 and `docs/roadmap.md` Phase 11.

| SRS ref | Requirement | Status |
|---|---|---|
| §4.5 | NBI "Retrieve devices" (list) `GET /devices` | ❌ Only `getDevice(id)` exists. No device-list operation. |
| §4.5 | NBI "Retry task" `POST` | ✅ Implemented (`retryTask`) and used by the administrator retry action. |
| §3.4 FR-WEB-024 | "Router-specific parameter restrictions" in validation | ❌ `ChangeWifiRequest` validates SSID/password generically; `RouterParameterMapping` has no per-router SSID/password rules. |
| §3.4 FR-WEB-024 | "SSID length" validation | ⚠️ Only `max:32`; no `min`, so a 1-character SSID is accepted. |
| §3.5 FR-WEB-034 | Inform customer the request is "waiting for the router to become available" | ⚠️ Status page only shows the `Pending` label + "We are checking for updates automatically." No router-availability explanation. |
| §4.1 | "Account/Profile — Customer account information" | ⚠️ `account/show.blade.php` is a placeholder ("will be available in a later phase"). |
| §5.3 | `mac_address` on routers | ⚠️ Stored and fillable, but **never displayed** in `router-details.blade.php`. |
| §7.2 NFR-WEB-015 | "appropriate rate limiting" | ⚠️ Only `throttle:login` exists. `POST /wifi/settings` has no route-level throttle (only business-rule checks). |
| §7.3 NFR-WEB-021 | Statuses reflect actual execution state | ✅ A scheduled sweeper now times out stale `Pending` requests; `routes/console.php` no longer only has `inspire`. |
| §10.6 | Backup & recovery | ❌ Not implemented (documented as an ops task only). |
| §9.3 | Manual PWA device testing | ⚠️ Outstanding (roadmap acknowledges). |
| §3.9 | ISP administrator dashboard (FR-WEB-058–068) | ✅ Implemented — role-protected `/admin` area with dashboard, customer/router/mapping management, request monitoring and retry, and an append-only audit log. |

---

# 2. Conflicting implementations / inconsistent logic

### 2.1 ✅ Cross-tenant leak in the rate-limit query (fixed)

`app/Http/Requests/ChangeWifiRequest.php` (~line 92):

```php
$recentRequestCount = WifiChangeRequest::forUser($user)
    ->where('submitted_at', '>=', now()->subMinutes(60))
    ->orWhere(function ($query): void {
        $query->whereNull('submitted_at')
            ->where('created_at', '>=', now()->subMinutes(60));
    })
    ->count();
```

`forUser()` adds `where user_id = ?`. Because `AND` binds tighter than `OR`, the SQL becomes:

```sql
(user_id = ? AND submitted_at >= ?) OR (submitted_at IS NULL AND created_at >= ?)
```

The second branch is **not scoped to the user** — it counts *every* customer's `submitted_at IS NULL` requests. The existing test (`wifi submission limits are isolated per customer`) passes only because it sets `submitted_at`. **Fixed:** the whole predicate is now wrapped in a closure so `forUser()` scopes both branches; regression test `unsubmitted requests from another customer do not consume the rate limit` covers the leak.

### 2.2 ✅ Job dispatched inside an open transaction (fixed)

`app/Http/Controllers/WifiController.php::store()`:

```php
$wifiChangeRequest = DB::transaction(function () { ... ApplyWifiConfiguration::dispatch(...); ... });
```

`config/queue.php` has `'after_commit' => false` for the `database` connection. A worker can pop the job **before the transaction commits**, so `WifiChangeRequest::find($id)` returns `null`, the job returns early, and the request stays `Pending` forever. Tests don't catch this because `phpunit.xml` sets `QUEUE_CONNECTION=sync`. **Fixed:** the dispatch now uses `->afterCommit()`; the dispatch test asserts the flag on the queued job.

### 2.3 ✅ Password visibility toggle is non-functional (fixed; FR-WEB-023)

`resources/views/components/password-toggle.blade.php` uses Alpine (`x-data`, `x-bind:type`). But:

- `resources/js/app.js` does **not** import Alpine.
- `layouts/app.blade.php` has no `@livewireScripts`.
- Livewire only auto-injects its bundle (which includes Alpine) when a component rendered — and `/wifi/settings` renders **no** Livewire component.

So Alpine is absent on the settings page and the toggle does nothing. The test `password visibility toggle is client side only` only asserts the HTML attributes exist, so it passes while the feature is broken. Note `resources/views/components/⚡password-toggle.blade.php` is an **empty file** — the Livewire SFC was evidently emptied during the switch to Alpine. **Fixed:** `@livewireStyles` and `@livewireScripts` are now in the shared layout, so Livewire's bundled Alpine loads on pages without Livewire components; the toggle test now asserts the script tag is present.

### 2.4 ✅ Page titles never render (fixed)

`layouts/app.blade.php` line 16:

```blade
<title>{{ $title ?? config('app.name', 'Laravel') }}</title>
```

Every view uses `@section('title', ...)`, but the layout never calls `@yield('title')`. `$title` is never defined, so **every page** shows the app name. The eight `@section('title')` calls are dead.

### 2.5 ✅ Retry policy can never complete (fixed; timeout < total backoff)

`config/genieacs.php`: `timeout_seconds = 60`, `retry_intervals_seconds = [10, 30, 60]` (100 s total).

`MonitorGenieAcsTask` computes `deadline = submitted_at + 60s`. Polls land at ~0 s, 10 s, 40 s, then 100 s — which is already past the deadline. Result: the request always ends `TimedOut` before `attempts` reaches `$tries` (4). The `if ($request->attempts >= $this->tries)` branch is effectively **dead code**, and the roadmap's "3 retries at 10s/30s/60s" is unreachable.

### 2.6 ✅ Two competing retry mechanisms with different terminal outcomes (fixed)

`MonitorGenieAcsTask` both `release()`s itself *and* declares `$tries = retry_count + 1`. The database queue driver counts `release()` as an attempt, so the queue's `failed()` handler (→ `markFailed`, status `Failed`) can fire before the internal cap (→ `markTimedOut`). The terminal status is therefore non-deterministic.

### 2.7 ✅ Job timeout equals the HTTP timeout (fixed)

`ApplyWifiConfiguration` / `MonitorGenieAcsTask` set `$this->timeout = config('genieacs.timeout_seconds')` (60 s), while the HTTP client uses `config('genieacs.timeout')` (also 60 s). The job can be killed mid-request. The job timeout should exceed the HTTP timeout.

### 2.8 ✅ Router selection is inconsistent between pages (fixed)

- `DashboardController` and `WifiController::create` now both use `Router::forUser($user)->latestFirst()->first()` → the same newest router with a stable tie-breaker.
- `RouterSeeder` now creates **one** router for the demo user, matching the manual's "One router per customer is assumed."

### 2.9 🟠 `RouterInformationService` conflates "parameter read failed" with "router offline"

```php
} catch (Throwable) {
    if ($router->status !== RouterStatus::Offline) {
        $router->forceFill(['status' => RouterStatus::Offline->value])->save();
    }
```

If `getDevice()` succeeds (router online) but `getWifiSettings()` fails, the router is still persisted as `Offline`. Also, this performs a **write during a GET request**, and the blanket `catch (Throwable)` would swallow a `QueryException` from that save.

### 2.10 🟠 Login identity lowercasing vs. case-sensitive lookup

`LoginRequest::prepareForValidation()` lowercases `identity`, then `AuthController` does `where('username', $identity)`. A username stored with uppercase characters can never authenticate, contradicting the manual's "case-insensitive" claim. Also `User::query()->where('username', $identity)->exists()` adds an extra query and creates a username-vs-email precedence quirk (acknowledged by a test).

### 2.11 🟠 `request_id` is always `null` in job logs

`ApplyWifiConfiguration` / `MonitorGenieAcsTask` log `request()->headers->get('X-Request-ID')`. In a queue worker there is no inbound HTTP request, so this is always `null` — yet `docs/manual.md` §4.4 promises "every exception context includes a `request_id`".

### 2.12 🟠 GenieACS API client shapes don't match real NBI (Phase 10 risk)

`GenieAcsApiClient` uses `/devices/{id}`, `/devices/{id}/parameters`, `/tasks/{id}`, `/tasks/{id}/retry`. Real GenieACS NBI uses query-string endpoints (`/devices/?query=...`, `/tasks/?query=...`), and `setParameterValues` expects `parameterValues` as `[name, value, type]` triples, not `{name, value}` objects. `GenieAcsService::getWifiSettings()` also expects a flat `ssid` key, but the NBI returns a nested parameter tree. `deviceIsOnline()` looks for `online`/`connected`/`reachable`, which GenieACS doesn't return (it exposes `_lastInform`). All of this will silently degrade to "SSID not available" / `Unknown` status against a real ACS.

### 2.13 🟡 Roadmap/implementation mismatch

`docs/roadmap.md` Phase 6 transition table says `Pending/Failed → Failed`, but `WifiConfigurationService::markFailed()` transitions from `[Pending, Processing]` only. Also Phase 4 says "password visibility toggle using a small Livewire component" — the implementation is Alpine.

---

# 3. Dead / redundant code

| Location | Issue |
|---|---|
| `WifiController::store()` | ✅ Unused outer assignment removed; the transaction and `afterCommit()` dispatch remain. |
| `DashboardController`, `RouterController`, `WifiController::create` | ✅ Unused `->with('wifiChangeRequests')` eager loads removed; `WifiChangeRequest::with('router')` remains for the request summary. |
| `resources/views/components/⚡password-toggle.blade.php` | ✅ Empty file deleted; the settings page uses the Alpine `password-toggle.blade.php` component. |
| `resources/views/components/⚡request-status-poller.blade.php` | ✅ Dead inline markup after `?>` removed; `render()` continues to use `livewire.request-status-poller`. |
| `resources/views/components/request-summary.blade.php` | ✅ Unused `WifiRequestStatus` import removed. |
| `resources/views/wifi/history.blade.php` | ✅ Inert `wire:key` removed from the non-Livewire history table. |
| `resources/views/wifi/settings.blade.php` | ✅ Duplicate hidden offline-warning block removed; the shared layout banner remains the single toggled element. |
| `app/Models/User.php::initials()` | ✅ Unused starter-kit helper removed. |
| `app/Models/User.php::active()` scope | ✅ Unused model scope and its test-only assertion removed; `UserFactory::active()` and `isEligibleForWifiChanges()` remain. |
| `Router::forUser()` / `WifiChangeRequest::forUser()` | ✅ Reviewed and retained: `WifiChangeRequest::forUser(int)` is used by the Livewire status poller, and `Router::forUser(int)` is covered by `RouterTest`. |
| `GenieAcsService::getWifiSettings()` | ✅ Unconsumed `ssidParameter`, `passwordParameter`, and `password` return keys removed; callers still receive `ssid`. |
| `GenieAcsService::retryTask()` / `GenieAcsClient::retryTask()` | ✅ Reviewed and retained as the planned NBI retry operation (§4.5); no app caller exists yet. |
| `RouterParameterMapping::data_model` | ✅ Removed from fillable/model metadata; the existing column and documented reference data remain untouched. |
| `MockGenieAcsClient::withDeviceFound()`, `withWifiRetrievalSuccess()`, `withConnectionSuccess()` | ✅ Unused mock helpers removed; failure/offline helpers remain. |
| `bootstrap/app.php` | ✅ Unused `active` middleware alias removed; routes use `EnsureActiveAccount::class` directly. |
| `EnsureActiveAccount` | ✅ Unreachable guest branch removed; `auth` still handles guests with the existing 401/redirect behavior. |
| `routes/web.php` | ✅ Shadowed `/manifest.json`, `/service-worker.js`, `/offline.html`, `/icons/{icon}` routes removed; static files in `public/` remain canonical. |
| `routes/web.php` `/icons/{icon}` | ✅ Removed with the shadowed PWA routes, eliminating the double validation. |
| `resources/views/welcome.blade.php` | ✅ Removed: `/` now redirects to `/dashboard` as the named `home` route; `route('home')` links and `SecurityHeadersTest` remain covered. |
| `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php` | ✅ Starter-kit tests deleted; `SecurityHeadersTest` still covers `/` returning 200. |
| `HistoryController` / `RequestStatusController` / `⚡request-status-poller` | ✅ Duplication removed via `WifiChangeRequest::SAFE_COLUMNS`; all three consumers use the model constant. |
| `config/genieacs.php` | ✅ `retry_intervals_seconds` is now env-configurable. |
| `config/genieacs.php` | ✅ `timeout` renamed to `http_timeout_seconds`; `timeout_seconds` renamed to `task_timeout_seconds`. |
| `AppServiceProvider` | ✅ Unused `Password::defaults(...)` configuration removed. |

---

# 4. Additional security / robustness notes

1. ✅ **`WifiChangeRequest` now hides password replay fields** (fixed): `wifi_password_encrypted` / `wifi_password_expires_at` are `#[Hidden]` and no longer in `#[Fillable]`.
2. **`DatabaseSeeder` creates `test@example.com` / `password`** — running `migrate --seed` in production would provision a known-credential account.
3. **Synchronous GenieACS calls on page render** — `DashboardController`, `RouterController`, and `WifiController::create` each make 2 blocking NBI calls (up to 60 s each) inside the request. This directly conflicts with NFR-WEB-001 (3 s page load).
4. **`ShouldBeUnique` without `uniqueFor`** relies on the cache lock driver; with `CACHE_STORE=array`/`file` uniqueness is weak.
5. ✅ **`MockGenieAcsClient` state now survives separate queue processes** (fixed): task status and applied SSID are persisted in the cache, so a real queued (non-`sync`) run completes and verifies correctly. The client remains `bind`-scoped, which is fine because no per-instance state is required.
6. **`manifest.json`** marks the same PNG as `"any maskable"` — Chrome warns maskable icons need safe-zone padding.
7. **`composer.json`** declares `"php": "^8.3"` while `AGENTS.md` states PHP 8.4.

---

# 5. Suggested priority order

1. ✅ Fix the `orWhere` precedence bug in `ChangeWifiRequest` (cross-tenant rate-limit leak).
2. ✅ Dispatch `ApplyWifiConfiguration` after commit (or enable `after_commit`).
3. ✅ Load Alpine (or restore the Livewire SFC) so the password toggle works.
4. ✅ Fix `@yield('title')` in the layout.
5. ✅ Reconcile `timeout_seconds` vs `retry_intervals_seconds`, and pick one retry authority (internal `attempts` **or** queue `$tries`). Queue `$tries` is now the single authority.
6. ✅ Add `#[Hidden]` to `WifiChangeRequest` and drop password fields from `Fillable`.
7. ✅ Unify router selection (`latest()` vs `first()`) and fix `RouterSeeder` to one router.
8. ✅ Remove the shadowed PWA routes (or move the assets out of `public/`) so headers actually apply.
9. ✅ Add a scheduled sweeper for stale `Pending` requests.
10. ✅ Clean up the dead code listed in §3.
11. Implement the ISP administrator dashboard (Phase 11 in `docs/roadmap.md`).