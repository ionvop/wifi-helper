# Implementation Roadmap — ISP Customer Wi-Fi Management PWA

**Document ID:** ROADMAP-ISP-WIFI-001  
**Version:** 1.1  
**Status:** Draft — Phase 0 decisions recorded; administrator dashboard added to scope
**Source:** `docs/proposal.md` (SRS-ISP-WIFI-001)  
**Last updated:** 2026-12-15

---

## 1. Purpose

This roadmap converts the Software Requirements Specification into an ordered, testable implementation plan. Each phase has a goal, concrete steps, tests, and exit criteria so progress can be measured against the SRS acceptance criteria.

The roadmap is written against the current repository baseline:

- Laravel 13 application with the blank Livewire starter kit installed.
- PHP 8.5 runtime per project guidelines; Composer requires `^8.5`.
- Pest 5, Pint, Larastan/PHPStan, Tailwind CSS 4, Vite, Livewire 4, and Blaze are available.
- SQLite is the configured database; the default `jobs` table already exists for the database queue driver.
- The default `users` migration exists today; `/` redirects to the authenticated dashboard.

The proposal specifies Blade, Tailwind CSS, and Alpine.js. Phase 0 confirms a Blade-first customer UI with Livewire/Blaze for status polling and form state. Do not add new dependencies without approval.

---

## 2. Guiding principles

1. **Mock first, real ACS later.** Build and test against `MockGenieAcsClient` before requiring GenieACS access.
2. **Server-side trust boundary.** Every router lookup and configuration action must verify that the authenticated customer owns the router.
3. **No plaintext Wi-Fi passwords.** Never store, log, or return submitted Wi-Fi passwords. Use short-lived encrypted storage only if retries require it.
4. **Asynchronous by default.** Configuration requests are persisted first, then processed by queued jobs.
5. **Explicit state machine.** Distinguish accepted task, executing task, and verified applied configuration.
6. **Idempotency and bounded retries.** Prevent duplicate tasks, track attempts, and stop at configured limits.
7. **Tests with every phase.** Feature tests cover HTTP/security boundaries; unit tests cover services, status interpretation, and retry logic.
8. **Small, reviewable increments.** Each phase should be shippable as one or more focused pull requests.
9. **Separate administrator surface.** Keep administrator routes, views, and authorization distinct from the customer-facing interface.

---

## 3. Phase overview

| Phase | Name | Main outcome | Exit criteria |
|---:|---|---|---|
| 0 | Discovery and decisions | Decisions recorded | No blocking decision remains before Phase 3; Phase 10 blockers listed |
| 1 | Foundation and data model | Domain schema, models, enums, factories | Migrations, models, and seed data tested |
| 2 | Authentication and account status | Customer login/logout/session flow | Auth and unauthorized-access tests pass |
| 3 | Dashboard and router information | Customer overview and assigned router display | Dashboard/router tests pass |
| 4 | Wi-Fi settings form | Validated SSID/password submission UX | Validation and confirmation tests pass |
| 5 | GenieACS integration layer | Client contract, mock, and real client skeleton | Mock and API client tests pass |
| 6 | Queue workflow and status engine | Jobs, retries, timeouts, status transitions | End-to-end mock configuration flow passes |
| 7 | Request status and history | Polling, history, pagination, password exclusion | Status/history tests pass |
| 8 | PWA shell | Manifest, service worker, offline/install pages | PWA tests and manual browser checks pass |
| 9 | Hardening and error handling | Rate limits, safe errors, security headers/cookies | Security/error tests pass |
| 10 | Real GenieACS integration | Actual NBI connectivity and router verification | Client infrastructure tests pass |
| 11 | ISP administrator dashboard | Admin authentication, customer/router/mapping management, request monitoring/retry, audit log | Admin authorization, CRUD, retry, and audit tests pass |
| 12 | Deployment and acceptance | Production config, workers, backups, final checklist | All SRS acceptance criteria verified |

---

## 4. Detailed roadmap

### Phase 0 — Discovery and decisions

**Goal:** Remove ambiguity before schema and UI work begins.

**Status:** Complete — decisions recorded in this roadmap on 2026-12-10; administrator dashboard decision added 2026-12-15.

**Decision record**

| # | Decision area | Recorded decision |
|---:|---|---|
| 1 | Initial release scope | Approved as documented in `docs/proposal.md`: customer authentication, dashboard, account and router information, current SSID retrieval, SSID/password change requests, request status/history, PWA support, mock GenieACS integration, and the ISP administrator dashboard (customer account management, router assignment, parameter mappings, cross-customer request monitoring/retry, and audit logging). Full router administration, firmware updates, router reboot, network-wide monitoring, general-purpose GenieACS administration, and separate-band configuration remain out of scope. |
| 2 | Authentication source | Local application `users` table with ISP-provisioned credentials and Laravel session authentication. External ISP authentication service integration is out of scope for the first release. |
| 3 | Frontend interaction model | Blade-first UI with Tailwind CSS and Livewire/Blaze for status polling and form state. Do not add an Alpine.js dependency without separate approval. |
| 4 | Wi-Fi bands | One combined SSID/password configuration for the first release. Separate 2.4 GHz and 5 GHz forms remain a future enhancement. |
| 5 | GenieACS details | Version, NBI URL/port, authentication method, credentials, network path, and test router are not yet supplied. These are Phase 10 blockers only; Phases 1–9 and 11 proceed with the mock driver. |
| 6 | Router details | Manufacturers, models, firmware versions, TR-069/TR-181 data models, and Wi-Fi parameter paths are not yet supplied. These are Phase 10 blockers only; Phases 1–9 and 11 use configurable mappings and mock data. |
| 7 | Business values | Maximum 5 requests per customer per rolling 60-minute period; 10-minute cooldown between accepted requests; 60-second task timeout; 3 retries after the initial attempt at 10s, 30s, and 60s; only `Active` accounts are eligible for Wi-Fi changes. |
| 8 | PWA branding | Name `ISP Wi-Fi Helper`; short name `Wi-Fi Helper`; theme color `#0f172a`; background color `#ffffff`; reuse existing Laravel icons temporarily until branded assets are supplied. |
| 9 | Decision record location | Decisions are recorded in this roadmap. `docs/proposal.md` has been updated to include the administrator dashboard in scope. |
| 10 | Administrator dashboard | In scope for the initial release. Implement a separate `/admin` area protected by role-based authorization. Administrators manage customer accounts, router assignments, router parameter mappings, and configuration requests, and can retry supported failures. Administrative actions are audited. The admin interface is not part of the customer PWA. |

**Exit criteria**

- No blocking decision remains open before Phase 3.
- GenieACS/router unknowns are explicitly marked as Phase 10 blockers, not Phase 1–9 blockers.
- Administrator dashboard scope is recorded and does not conflict with the out-of-scope list.

---

### Phase 1 — Foundation and data model

**Goal:** Create the domain schema and models needed by all later phases.

**Status:** Complete — implemented and verified on 2026-12-10.

**Completion note:** Verified with `php artisan test --compact tests/Unit/Enums`, `php artisan test --compact tests/Feature/Models`, `php artisan test --compact tests/Feature/Database/DemoSeederTest.php`, `php artisan migrate:fresh --seed --force`, `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`, and `vendor/bin/phpstan analyse --memory-limit=1G`.

**Steps**

1. Extend the existing `users` table with ISP-specific fields:
   - `isp_customer_id`
   - `username`
   - `status`
   - Keep Laravel auth fields and add appropriate unique indexes.
2. Create a `routers` table with:
   - `user_id`, `genieacs_device_id`, `serial_number`, `mac_address`
   - `manufacturer`, `model`, `firmware_version`, `status`
   - Timestamps and indexes on `user_id`, `genieacs_device_id`, and `serial_number`.
3. Create a `wifi_change_requests` table with:
   - `router_id`, `user_id`, `genieacs_task_id`, `requested_ssid`
   - `status`, `error_message`, `attempts`, `idempotency_key`
   - `submitted_at`, `completed_at`, timestamps
   - Indexes on `user_id`, `router_id`, `status`, and `created_at`.
   - Do **not** add a password column.
4. Create a `router_parameter_mappings` table with:
   - `manufacturer`, `model`, `firmware_version`, `data_model`
   - `ssid_parameter`, `password_parameter`, `enabled`
   - Timestamps and a lookup index.
5. Add enums:
   - `WifiRequestStatus`: `Pending`, `Processing`, `Successful`, `Failed`, `TimedOut`.
   - `RouterStatus`: at minimum `Online`, `Offline`, `Unknown`.
   - `AccountStatus`: `Active`, `Suspended`, `Inactive`; only `Active` accounts are eligible for Wi-Fi changes.
6. Add Eloquent models with explicit casts, relationships, and PHPDoc generics for Larastan:
   - `User` has many `Router` and `WifiChangeRequest`.
   - `Router` belongs to `User` and has many `WifiChangeRequest`.
   - `WifiChangeRequest` belongs to `Router` and `User`.
   - `RouterParameterMapping` is lookup-only.
7. Add model scopes for ownership and active-request filtering, for example `forUser()`, `active()`, and `latestFirst()`.
8. Create factories and seeders for users, routers, mappings, and historical requests.
9. Add a seeder/demo path that uses the mock GenieACS driver so the app is usable without real ACS access.

**Tests**

- Unit tests for enum values and casts.
- Feature tests for schema relationships and factory creation.
- Feature test proving a customer cannot load another customer's router through a scoped query.

**Exit criteria**

- `php artisan migrate:fresh --seed` succeeds on SQLite.
- Relationship, scope, and factory tests pass.
- No Wi-Fi password field exists in the database schema.

---

### Phase 2 — Authentication and account status

**Goal:** Implement secure customer login, logout, session handling, and account eligibility checks.

**Status:** Complete — implemented and verified on 2026-12-10.

**Completion note:** Verified with `php artisan test --compact tests/Feature/Auth`, `php artisan test --compact`, `php artisan route:list --except-vendor`, `vendor/bin/pint --dirty --format agent`, and `vendor/bin/phpstan analyse --memory-limit=1G`.

**Steps**

1. Add named routes for login, logout, and the authenticated dashboard area.
2. Implement `LoginRequest` with validation and rate limiting.
3. Implement `AuthController` using Laravel session authentication against the local `users` table with ISP-provisioned credentials:
   - `create()` shows the login form.
   - `store()` validates, authenticates, regenerates the session, and redirects to the dashboard.
   - `destroy()` logs out and invalidates the session.
4. Add middleware or an account-status guard that allows only `Active` accounts and rejects suspended/inactive users, logging them out where appropriate.
5. Protect all customer routes with `auth` plus the account-status guard.
6. Build the login Blade view with Tailwind styling and field-specific validation errors.
7. Configure session cookie attributes for production: `Secure`, `HttpOnly`, and `SameSite=Lax` or `Strict`.
8. Customize authentication error responses so invalid credentials do not reveal whether an account exists.

**Tests**

- Valid login creates a session and redirects to the dashboard.
- Invalid credentials show a generic authentication error.
- Suspended/inactive users cannot access protected pages.
- Guest requests to protected pages redirect to login for HTML and return 401 for JSON.
- Logout invalidates the session.
- Login is rate limited after repeated failures.

**Exit criteria**

- All authentication and authorization tests pass.
- No protected route is accessible without an eligible authenticated session.

---

### Phase 3 — Dashboard and router information

**Goal:** Give customers a useful overview of their account, router, and current Wi-Fi SSID.

**Status:** Complete — implemented and verified on 2026-12-10.

**Completion note:** Verified with `php artisan test --compact tests/Feature/DashboardTest.php tests/Feature/RouterTest.php`, `php artisan test --compact`, `php artisan route:list --except-vendor`, `npm run build`, `vendor/bin/pint --dirty --format agent`, and `vendor/bin/phpstan analyse --memory-limit=1G`. The dashboard and router page resolve routers through ownership-scoped queries, display mock-client SSID data with customer-safe failure messages, and link to the account and PWA install guide pages.

**Steps**

1. Implement `DashboardController` and `RouterController` with eager-loaded relationships to avoid N+1 queries.
2. Resolve the authenticated customer's assigned router through a server-side ownership scope.
3. Display:
   - Customer name and ISP customer ID.
   - Router manufacturer, model, serial number, firmware version, and management status.
   - Current Wi-Fi SSID from the GenieACS abstraction when available.
   - Most recent configuration request summary.
4. Add an appropriate empty state when no router is assigned.
5. Add navigation links to Wi-Fi settings, request status, history, account, and PWA installation guide.
6. Build responsive Blade layouts and components:
   - `layouts/app`
   - `components/nav`
   - `dashboard/index`
   - `router/show` or a dashboard router panel
7. Ensure router availability and SSID retrieval failures show customer-safe messages without exposing GenieACS internals.

**Tests**

- Dashboard shows the authenticated customer's data only.
- Dashboard shows the assigned router and SSID from the mock client.
- Customer with no router sees the missing-router message.
- Customer cannot access another customer's router route.
- Dashboard query count remains stable with multiple routers/requests.

**Exit criteria**

- Dashboard and router tests pass.
- All router data is loaded through ownership-checked queries.

---

### Phase 4 — Wi-Fi settings form and validation

**Goal:** Let customers submit new SSID/password values with clear validation and confirmation.

**Status:** Complete — implemented and verified on 2026-12-10.

**Completion note:** Verified with `php artisan test --compact tests/Feature/WifiSettingsTest.php`, `php artisan test --compact`, `php artisan route:list --except-vendor`, `npm run build`, `vendor/bin/pint --dirty --format agent`, and `vendor/bin/phpstan analyse --memory-limit=1G`. The combined settings form validates SSID/password values (including per-router length ranges and optional patterns), requires confirmation, enforces router mapping and duplicate/idempotency checks, creates a pending request, dispatches a request-ID-only job, and redirects with a flash message. The submitted Wi-Fi password is never stored, logged, or returned.

**Steps**

1. Implement `WifiController` for the single combined settings page and submission endpoint; separate 2.4 GHz and 5 GHz forms are out of scope for the first release.
2. Implement `ChangeWifiRequest` with validation for:
   - Required SSID and password.
   - SSID length and allowed characters.
   - Password length and allowed characters.
   - Router-specific restrictions from `RouterParameterMapping` where applicable.
3. Add a password visibility toggle using Alpine.js.
4. Add a confirmation step warning that connected devices may be disconnected.
5. Prevent duplicate submissions while an identical request is active:
   - Check for an active request for the same router/customer/SSID.
   - Use an idempotency key from the form.
   - Add a database constraint where supported by the target database.
6. On acceptance, create a `WifiChangeRequest` with status `Pending` and dispatch the background job.
7. Redirect to the request-status page with a flash message.
8. Never echo the submitted password back into the response, logs, or history.

**Tests**

- Valid submission creates a request and dispatches the job.
- Invalid SSID/password returns field-specific errors.
- Duplicate active submission is rejected or ignored.
- Confirmation step is required before final submission.
- Password is absent from response HTML, JSON, logs, and database.

**Exit criteria**

- Validation, confirmation, duplicate-prevention, and password-exclusion tests pass.
- The form works on mobile and desktop widths.

---

### Phase 5 — GenieACS integration layer

**Goal:** Isolate all GenieACS communication behind a testable contract.

**Status:** Complete — implemented and verified on 2026-12-10.

**Completion note:** Verified with `php artisan test --compact tests/Unit/Services/GenieACS tests/Unit/Services/RouterServiceTest.php tests/Feature/GenieAcsMockDriverTest.php`, `php artisan test --compact tests/Feature/DashboardTest.php tests/Feature/WifiSettingsTest.php tests/Feature/Database/DemoSeederTest.php`, `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`, and `vendor/bin/phpstan analyse --memory-limit=1G`. The contract now has mock and HTTP API implementations, configurable mock scenarios, response normalization, safe exception translation, parameter mapping resolution, and server-side-only credentials.

**Steps**

1. Add `config/genieacs.php` with:
   - `driver` (`mock` or `api`; `mock` is the default for development and CI)
   - `base_url`, `nbi_port`, `username`, `password`
   - `connect_timeout`, `http_timeout_seconds`
   - `task_timeout_seconds` defaulting to 60
   - `retry_count` defaulting to 3 and `retry_intervals_seconds` defaulting to `[10, 30, 60]`
2. Define `App\Services\GenieACS\Contracts\GenieAcsClient` with:
   - `getDevices(): array`
   - `getDevice(string $deviceId): array`
   - `getWifiSettings(string $deviceId, ?string $ssidParameter = null): array`
   - `changeWifiSettings(string $deviceId, array $parameters): array`
   - `getTask(string $taskId): array`
   - `retryTask(string $taskId): array`
3. Implement `MockGenieAcsClient` with configurable scenarios:
   - Device found/missing.
   - Parameter retrieval success/failure.
   - Task accepted/pending/successful/failed/timed out.
   - Router offline.
   - Connection failure.
4. Implement `GenieAcsApiClient` using Laravel HTTP client with configured timeouts and NBI authentication.
5. Implement `GenieAcsService` to normalize responses and translate client errors into `GenieAcsException`.
6. Implement `RouterService` to resolve parameter mappings by manufacturer/model/firmware and fall back safely.
7. Bind the configured driver in `AppServiceProvider` or a dedicated provider.
8. Ensure credentials come only from server-side environment/config and are never passed to views or JavaScript.

**Tests**

- Unit tests for mock scenarios.
- Unit tests for response normalization and exception translation.
- HTTP fake tests for `GenieAcsApiClient` request paths, headers, and timeouts.
- Feature test proving the app works with `GENIEACS_DRIVER=mock`.

**Exit criteria**

- All GenieACS calls go through the contract.
- No controller or Blade view directly references GenieACS URLs or credentials.
- Mock mode covers every scenario listed in SRS section 9.4.

---

### Phase 6 — Queue workflow and status engine

**Goal:** Process configuration requests asynchronously with accurate, bounded status transitions.

**Steps**

1. Implement `ApplyWifiConfiguration` job:
   - Load the request with its router and owner.
   - Skip if already terminal or already has an active GenieACS task.
   - Resolve parameter mapping.
   - Submit task through `GenieAcsClient`.
   - Store `genieacs_task_id` and move status to `Processing`.
   - Dispatch `MonitorGenieAcsTask`.
2. Implement `MonitorGenieAcsTask` job:
   - Poll `getTask()` with backoff.
   - Interpret task state into `Pending`, `Processing`, `Successful`, `Failed`, or `TimedOut`.
   - Verify applied SSID through `getWifiSettings()` before marking `Successful`.
   - Set `completed_at` only on terminal states.
   - Respect the queue-owned maximum attempts and the derived task deadline.
3. Define the status transition rules explicitly:

   | From | To | Trigger |
   |---|---|---|
   | Pending | Processing | GenieACS accepted task |
   | Pending/Processing | Failed | Submission failed before task creation or the router rejected the change |
   | Processing | Successful | Task executed and SSID verified |
   | Processing | Failed | Task failed or verification failed |
   | Processing | TimedOut | Deadline exceeded |

4. Add controlled retry behavior:
   - Let the queue's `$tries` and `$backoff` own the retry budget; the `attempts` column is informational only.
   - Use the configured 10s, 30s, and 60s retry intervals, with at most 3 retries after the initial attempt.
   - Derive the task deadline from the retry budget so every configured retry is reachable.
   - Check existing task state before retrying uncertain operations.
   - Never retry indefinitely.
5. Add encrypted, short-lived retry storage only if password replay is required; delete it on terminal status.
6. Configure the database queue driver and document the worker command in the deployment phase.
7. Add failed-job logging with request ID but without credentials.

**Tests**

- Job test: accepted task stores task ID and dispatches monitor job.
- Job test: pending task remains pending/processing without false success.
- Job test: successful task plus SSID verification marks request successful.
- Job test: failed task marks request failed with a safe error message.
- Job test: timeout marks request timed out.
- Job test: duplicate job does not create a second GenieACS task.
- Job test: retry stops at the configured maximum.

**Exit criteria**

- End-to-end mock submission flow passes from form to verified success.
- Status values reflect actual execution state, not just task acceptance.
- No job or log contains a plaintext Wi-Fi password.

**Status: Complete**

- `ApplyWifiConfiguration` submits SSID and password through the GenieACS contract, stores the task ID, moves the request to `Processing`, and dispatches `MonitorGenieAcsTask`.
- `MonitorGenieAcsTask` polls with bounded retries, verifies the applied SSID before `Successful`, and sets `completed_at` only on terminal states. It polls before applying the deadline check, so a task that completes at the deadline is verified rather than timed out.
- Password replay uses an encrypted, short-lived database field that is deleted after submission or on terminal status; jobs receive only the request ID.
- Job failure logs capture a request ID at dispatch time and pass it from the submission job to the monitor job.
- Cancellation is out of scope for the first release; no customer-facing cancellation endpoint was added in this phase.

---

### Phase 7 — Request status and history

**Goal:** Let customers monitor active requests and review past changes.

**Steps**

1. Implement `RequestStatusController` and a status page showing:
   - Request ID.
   - Current status.
   - Submitted time.
   - Requested SSID.
   - Customer-safe error message when failed.
2. Add automatic refresh while a request is active using Livewire polling.
3. Add `HistoryController` and paginated history page showing:
   - Request date/time.
   - Requested SSID.
   - Status.
   - Completion date/time when available.
4. Exclude passwords from all history queries, views, and API responses.
5. Add filters or incremental loading only if needed after pagination is in place.
6. Add a link from the dashboard to the most recent request.

**Tests**

- Status page shows the authenticated customer's request only.
- Active request page refreshes status from the database.
- History is paginated and ordered newest first.
- History never contains password fields.
- Another customer's request ID returns 404/403.

**Exit criteria**

- Status and history tests pass.
- Customers can retrieve request state after navigating away or reopening the app.

**Status: Complete**

- `RequestStatusController` resolves a specific request by ID or falls back to the customer's latest request, with ownership-scoped queries that return 404 for foreign IDs.
- The status page shows request ID, status, submitted time, requested SSID, and customer-safe error messages; a Livewire SFC polls every 3 seconds only while the request is active.
- `HistoryController` returns ownership-scoped, newest-first, paginated history with request time, SSID, status, and completion time.
- Status and history queries select explicit safe columns, excluding encrypted password replay fields from views and responses; no new API endpoint was added.
- The dashboard links directly to the most recent request, and the request summary uses human-readable status labels.
- Verified with `php artisan test --compact tests/Feature/RequestStatusTest.php tests/Feature/RequestHistoryTest.php tests/Feature/WifiSettingsTest.php tests/Feature/DashboardTest.php`, `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse --memory-limit=1G`, and `php artisan route:list --except-vendor`.

---

### Phase 8 — PWA shell

**Goal:** Make the application installable and safe offline.

**Steps**

1. Add `public/manifest.json` with:
   - `name`: `ISP Wi-Fi Helper`
   - `short_name`: `Wi-Fi Helper`
   - `start_url`, `scope`
   - `display: standalone`
   - `theme_color`: `#0f172a`
   - `background_color`: `#ffffff`
   - Icons in required sizes.
2. Reuse the existing Laravel icons temporarily; replace them under `public/images/` or `public/icons/` when branded assets are supplied.
3. Add `public/service-worker.js` to cache only static assets:
   - CSS, JS, icons, and the offline page.
   - Do not cache authenticated HTML, JSON responses, or configuration pages.
4. Register the service worker from `resources/js/app.js`.
5. Add an offline page and an online/offline indicator using browser events.
6. Block configuration submission while offline.
7. Add an installation guide page with:
   - Android/browser install steps.
   - iOS “Add to Home Screen” instructions.
   - Desktop browser instructions where applicable.
8. Add update handling that prompts or informs the user when a new service worker is waiting.
9. Run `npm run build` after adding frontend assets so the Vite manifest is current.

**Tests**

- Manifest file contains valid JSON with required fields.
- Icon files are present and have valid dimensions.
- Service worker file is present at the root scope.
- Service worker registration script is present.
- Offline page file is present and contains a clear message.
- Sensitive pages are not cached by service worker rules.
- Manual checks on Chrome Android, Safari iOS, Chrome desktop, Edge, and Safari macOS.

**Exit criteria**

- PWA tests and manual browser checks pass.
- Offline mode never submits configuration requests.

**Status: Complete**

- Added `public/manifest.json` with the approved branding, `/dashboard` start URL, `/` scope, standalone display, theme/background colors, and temporary 192×192/512×512 PNG icons under `public/icons/`.
- Added separate `any` and `maskable` icon entries; the maskable PNGs include safe-zone padding on an opaque background.
- Added a static-only `public/service-worker.js` that precaches the offline page and icons, runtime-caches only `/build/assets/` and static icon/favicon paths, serves the offline page for failed navigations, and never caches authenticated HTML, JSON, or configuration pages.
- Registered the service worker from `resources/js/app.js` with update detection, `SKIP_WAITING` activation, and reload-on-update handling; added online/offline and update UI to the shared layout.
- Added a public offline fallback at `/offline.html`, client-side Wi-Fi submission blocking while offline, and platform-specific install instructions at the authenticated `/pwa/install` route (`pwa.install`), linked from the account page.
- Verified with `php artisan test --compact tests/Feature/PwaShellTest.php tests/Feature/PwaInstallGuideTest.php`, `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse --memory-limit=1G`, `php artisan route:list --except-vendor`, and `npm run build`.
- Manual browser checks remain for Chrome Android, Safari iOS, Chrome desktop, Edge, and Safari macOS; use the checklist in `docs/manual.md` §4.10 and record results here.

---

### Phase 9 — Hardening and error handling

**Goal:** Protect customers, credentials, and infrastructure details before production integration.

**Steps**

1. Add rate limiting for login and Wi-Fi submission routes: at most 5 Wi-Fi requests per customer per rolling 60-minute period, with a 10-minute cooldown between accepted requests.
2. Add generic error pages for 403, 404, 419, 500, and offline states.
3. Ensure validation errors are field-specific and safe.
4. Ensure GenieACS failures log technical detail server-side but show generic customer messages.
5. Verify HTTPS enforcement and secure cookies in production configuration.
6. Add CSRF protection to all state-changing web routes.
7. Audit logs, exceptions, and telemetry for SSID/password leakage.
8. Audit service worker cache rules for sensitive data.
9. Add security headers where appropriate and supported by the hosting environment.
10. Run Pint, PHPStan, Pest, and the frontend build.

**Tests**

- CSRF token missing on POST returns 419.
- Rate-limited routes return expected responses.
- Server error page does not expose stack traces.
- GenieACS exception page does not expose URLs, credentials, or device internals.
- Logs contain request IDs but no Wi-Fi passwords.

**Exit criteria**

- Security/error tests pass.
- A credential-leak audit finds no plaintext Wi-Fi passwords in code, database, logs, or frontend assets.

**Status: Complete**

- Wi-Fi submissions are limited to five accepted requests per customer in a true rolling 60-minute window and enforce a 10-minute per-customer cooldown through `ChangeWifiRequest` validation. The submission route also has a route-level `throttle:wifi-settings` limiter (10 requests per minute per user + IP).
- Generic 403, 404, 419, and 500 Blade error pages were added; the existing offline page remains the offline state. GenieACS exceptions render generic HTML/JSON responses without exception messages, URLs, credentials, or device internals.
- Global exception context adds a request ID, and GenieACS job failures log only allow-listed technical context plus exception type and request ID.
- Production HTTPS forcing, trusted proxy configuration, conservative security headers, and `Cache-Control: no-store` for authenticated responses were added. Secure cookie settings were verified.
- Security/error tests cover CSRF 419, rate limits/cooldown, generic error pages, GenieACS leakage, safe logs, headers, HTTPS, cookies, and built-asset credential exclusion.
- Verified with `php artisan test --compact tests/Feature/WifiSettingsTest.php tests/Feature/ErrorHandlingTest.php tests/Feature/Jobs/ApplyWifiConfigurationTest.php tests/Feature/SecurityHeadersTest.php tests/Feature/PwaShellTest.php`, `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse --memory-limit=1G`, `php artisan test --compact`, and `npm run build`. A credential-leak audit found no plaintext Wi-Fi password fixtures in application code, database fixtures, logs, or built frontend assets.

---

### Phase 10 — Real GenieACS integration

**Goal:** Replace mock behavior with verified client infrastructure.

**Steps**

1. Confirm all Phase 0 client inputs are available: GenieACS version, NBI URL/port, authentication method, credentials, network path, and test router; router manufacturers, models, firmware versions, TR-069/TR-181 data models, and Wi-Fi parameter paths.
2. Configure `GENIEACS_DRIVER=api` and environment values for base URL, port, and credentials.
3. Verify NBI connectivity from the application server, not from the browser.
4. Retrieve a known test router by device ID.
5. Identify and configure the correct SSID and password parameter paths for each supported router model.
6. Retrieve current Wi-Fi settings from the physical test router.
7. Submit an SSID-only change and verify it on the router.
8. Submit a password-only change and verify it on the router.
9. Submit a combined SSID/password change and verify it on the router.
10. Test offline router behavior, task failure, timeout, and retry handling.
11. Compare real NBI response shapes with `GenieAcsService` normalization and adjust mappings as needed.
12. Keep mock tests passing after any real-client adjustments.

**Tests**

- SRS section 9.5 integration checklist executed and recorded.
- TC-WEB-009 through TC-WEB-014 and TC-WEB-022 verified against real GenieACS.
- Physical router verification completed for SSID and password changes.

**Exit criteria**

- Real GenieACS integration passes with the client's test router.
- Mock mode remains fully functional for development and CI.

**Status:** Client-side NBI alignment is complete (Tasks 9–13): query-string device/task endpoints, `[name, value, type]` parameter triples, nested payload normalization, `_lastInform` online detection, and the mapped SSID parameter path. Real-ACS verification remains pending the client's GenieACS version, NBI credentials, and a physical test router.

---

### Phase 11 — ISP Administrator Dashboard

**Goal:** Give ISP staff a secure, separate interface for managing customers, routers, parameter mappings, and configuration requests.

**Status:** Complete — implemented and verified on 2026-12-16.

**Completion note:** The role-protected `/admin` area now includes the dashboard summary, customer and router management, parameter-mapping management (including per-router validation restrictions), cross-customer request monitoring and retry, and an append-only audit log. Authorization, CRUD, retry, audit, and secret-exposure tests pass; customers receive 403 on every administrator route.

**Steps**

1. Add a `role` column to `users` (`customer` or `admin`) with a safe default of `customer`, and add an `AdminAuditLog` model and migration.
2. Add an `EnsureAdmin` middleware and protect all `/admin` routes with `auth`, `EnsureActiveAccount`, and `EnsureAdmin`.
3. Implement `Admin\DashboardController` with summary counts for customers, routers, request statuses, and recent failures.
4. Implement customer management:
   - List/search customers.
   - Create, view, and update customer accounts.
   - Reset customer passwords.
   - Suspend, deactivate, and reactivate accounts.
5. Implement router assignment management:
   - List/search routers.
   - Assign and reassign routers.
   - Update router metadata and management status.
6. Implement router parameter mapping management:
   - List/search mappings.
   - Create, update, enable, and disable mappings.
7. Implement cross-customer request monitoring:
   - List/filter requests by status, customer, router, and date.
   - Show request details without exposing Wi-Fi passwords.
   - Retry supported failed requests through the existing queue workflow.
8. Add an audit log for administrative actions, excluding secrets.
9. Add a separate admin layout and navigation; do not include admin routes in the customer PWA manifest or service worker scope.
10. Add validation requests for admin forms and field-specific error messages.

**Tests**

- Customer and guest requests to `/admin` routes return 403 or redirect to login.
- Administrator can view the dashboard summary.
- Administrator can create, update, suspend, and reactivate a customer.
- Administrator can assign and reassign a router.
- Administrator can create, update, enable, and disable a parameter mapping.
- Administrator can filter requests and retry a supported failed request.
- Retry respects idempotency, retry budget, and status transitions.
- Administrative actions create audit entries without secrets.
- Admin pages never expose Wi-Fi passwords or GenieACS credentials.

**Exit criteria**

- Admin authorization, CRUD, retry, and audit tests pass.
- Customers cannot access administrator routes or operations.
- The admin interface is excluded from the customer PWA scope.

---

### Phase 12 — Deployment and acceptance

**Goal:** Deploy the application and verify the SRS acceptance criteria.

**Steps**

1. Prepare production `.env` values:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL`
   - SQLite database path
   - `QUEUE_CONNECTION=database`
   - GenieACS driver and credentials
2. Run migrations and seed required router parameter mappings.
3. Provision at least one administrator account and document the provisioning/revocation process.
4. Verify administrator routes are inaccessible to customer accounts.
5. Start and monitor queue workers with `php artisan queue:work --tries=4 --timeout=70`; use a process supervisor in production.
6. Configure the Laravel scheduler cron entry so the stale `Pending` request sweeper runs every minute.
7. Configure backups for the SQLite database and uploaded assets. The scheduled `php artisan db:backup` command copies the database to `storage/app/backups` and prunes backups older than `BACKUP_RETENTION_DAYS` (default 7).
8. Configure HTTPS, domain, and PWA asset serving.
9. Configure failed-job monitoring and log rotation.
10. Run the full verification suite:
    - `php artisan test --compact`
    - `vendor/bin/pint --dirty --format agent`
    - `vendor/bin/phpstan analyse --memory-limit=1G`
    - `npm run build`
11. Execute the final acceptance checklist in section 6, including the manual PWA device-testing checklist in `docs/manual.md` §4.10.
12. Obtain client sign-off against SRS section 14.

**Exit criteria**

- Production deployment is stable.
- Queue workers process configuration jobs.
- Backups are recoverable.
- All acceptance criteria are verified or explicitly waived by the client.

---

## 5. Verification gates

Run the narrowest relevant tests after each change, then the full suite before each phase exit.

| Check | Command / action | When |
|---|---|---|
| Feature/unit tests | `php artisan test --compact` | After each feature change and phase exit |
| Formatting | `vendor/bin/pint --dirty --format agent` | After any PHP file change |
| Static analysis | `vendor/bin/phpstan analyse --memory-limit=1G` | Before phase exit |
| Frontend build | `npm run build` | After Blade/Tailwind/JS/PWA asset changes |
| Queue flow | `php artisan queue:work` with mock driver | Phase 6 onward |
| Manual PWA checks | Install and offline tests on target browsers | Phase 8 and final acceptance |

Feature tests inherit `RefreshDatabase` centrally from `tests/Pest.php`; do not duplicate that setup in each test file.

---

## 6. Final acceptance checklist

| # | SRS acceptance criterion | Verified in |
|---:|---|---|
| 1 | Customers authenticate with valid ISP credentials | Phase 2 |
| 2 | Customers access the app through a browser | Phase 3 |
| 3 | Customers install the app as a PWA | Phase 8 |
| 4 | Customers view assigned router information | Phase 3 |
| 5 | Customers view current Wi-Fi SSID | Phase 3 / Phase 10 |
| 6 | Customers submit new SSID and password values | Phase 4 |
| 7 | All configuration requests are validated | Phase 4 |
| 8 | Router ownership is verified server-side | Phases 1–4 |
| 9 | Configuration tasks are submitted through GenieACS NBI | Phases 5–6 / Phase 10 |
| 10 | Requests are monitored asynchronously | Phase 6 |
| 11 | Queued tasks are distinguished from applied configurations | Phase 6 |
| 12 | Customers view configuration history | Phase 7 |
| 13 | Unavailable routers and GenieACS failures are handled | Phases 5–6 / Phase 10 |
| 14 | Sensitive credentials are protected | Phases 1, 4, 5, 9 |
| 15 | Mock GenieACS mode works without ACS access | Phase 5 |
| 16 | Real GenieACS integration works with test routers | Phase 10 |
| 17 | Responsive interface works on supported browsers | Phases 3, 4, 8 |
| 18 | Administrators authenticate and access a dedicated dashboard | Phase 11 |
| 19 | Administrators manage customer accounts | Phase 11 |
| 20 | Administrators assign routers and manage parameter mappings | Phase 11 |
| 21 | Administrators monitor and retry configuration requests | Phase 11 |
| 22 | Administrative actions are audited | Phase 11 |
| 23 | Customers cannot access administrator functionality | Phase 11 |

Manual PWA device checks are recorded using the checklist in `docs/manual.md` §4.10. Automated tests cover the static assets, routes, registration bundle, icon dimensions, and sensitive-cache exclusions; the checklist covers real-device install, standalone mode, offline behavior, update prompts, responsive layout, and session persistence.

---

## 7. SRS traceability

| SRS section | Requirements | Roadmap phase |
|---|---|---|
| 3.1 Authentication and sessions | FR-WEB-001–008 | Phase 2 |
| 3.2 Dashboard | FR-WEB-009–014 | Phase 3 |
| 3.3 Router management | FR-WEB-015–019 | Phases 1, 3, 5 |
| 3.4 Wi-Fi configuration | FR-WEB-020–029 | Phases 4, 5 |
| 3.5 Request monitoring | FR-WEB-030–037 | Phases 6, 7 |
| 3.6 Configuration history | FR-WEB-038–041 | Phase 7 |
| 3.7 PWA functionality | FR-WEB-042–052 | Phase 8 |
| 3.8 Error handling | FR-WEB-053–057 | Phases 5, 9 |
| 3.9 ISP administrator dashboard | FR-WEB-058–068 | Phase 11 |
| 4 External interfaces | UI, browser, DB, NBI | Phases 3, 5, 8, 11 |
| 5 Database requirements | Users, routers, requests, mappings, audit logs | Phases 1, 11 |
| 6 Architecture | Services, jobs, retry/idempotency | Phases 5, 6 |
| 7 Non-functional | Performance, security, reliability, maintainability, administration | Phases 1, 3, 6, 9, 11, 12 |
| 8 Error scenarios | Expected error behavior | Phase 9 |
| 9 Testing | Unit, feature, PWA, mock, real integration | All phases |
| 10 Deployment | Environment, workers, HTTPS, backups, admin access | Phase 12 |
| 11 Client dependencies | GenieACS/router/customer inputs | Phase 0 decisions; Phase 10 inputs |
| 12 Out of scope | Excluded features; administrator dashboard is in scope | Guardrail throughout |
| 14 Acceptance criteria | Final sign-off | Phase 12 |

---

## 8. Suggested pull request sequence

1. Domain migrations, models, enums, factories, and seeders.
2. Authentication and protected route shell.
3. Dashboard and router panels with mock SSID retrieval.
4. Wi-Fi settings form, validation, and duplicate prevention.
5. GenieACS contract, mock client, API client skeleton, and config.
6. Queue jobs and status state machine.
7. Request status and history pages.
8. PWA manifest, service worker, offline page, and install guide.
9. Hardening, rate limits, and error pages.
10. Real GenieACS configuration and router mapping updates.
11. ISP administrator dashboard: role, middleware, customer/router/mapping management, request monitoring/retry, and audit log.
12. Deployment configuration and final acceptance verification.

---

## 9. Guardrails and risks

| Risk / guardrail | Mitigation |
|---|---|
| Proposal says Blade/Alpine; starter kit includes Livewire/Blaze | Phase 0 decision: keep Blade-first and use Livewire/Blaze for status polling and form state |
| GenieACS access delayed | Mock driver unblocks Phases 1–9 and 11; real integration is isolated in Phase 10 |
| Unknown router parameter paths | Configurable `router_parameter_mappings` table and client input gate |
| Duplicate configuration tasks | Idempotency key, active-request check, job-level task-state check |
| False success on task acceptance | Verify SSID through GenieACS before marking `Successful` |
| Password leakage | No password column, no password in responses/logs, encrypted short-lived retry storage only if required |
| Service worker caching sensitive pages | Cache static assets only; never cache authenticated HTML/JSON |
| SQLite queue contention | Keep jobs short, use bounded retries, monitor workers in production |
| Administrator privilege escalation | Role-based `EnsureAdmin` middleware, server-side authorization on every admin route, and tests proving customers receive 403 |
| Admin dashboard scope creep into network-wide monitoring | Keep the admin dashboard limited to customer, router, mapping, and request management; network-wide monitoring and general-purpose GenieACS administration remain out of scope |
| Sensitive data in audit logs | Store only allow-listed fields; never store Wi-Fi passwords or GenieACS credentials |
| Scope creep into router administration | Treat SRS section 12 as a hard boundary; the administrator dashboard is limited to account, router-assignment, mapping, and request management |

---

## 10. Definition of done for every phase

A phase is complete only when:

- All listed steps are implemented.
- Relevant tests are added and passing.
- PHP files are formatted with Pint.
- PHPStan passes with the project memory limit.
- Frontend assets are rebuilt if views, CSS, or JS changed.
- No plaintext Wi-Fi password appears in code, database, logs, responses, or frontend assets.
- Customer-facing errors are understandable and do not expose infrastructure details.
- Administrator routes are protected by role-based authorization and covered by tests.
- Administrative actions are audited without storing secrets.
- This roadmap's phase exit criteria are checked and accepted.
