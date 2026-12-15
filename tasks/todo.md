# Admin Dashboard Task List

Source plan: `tasks/plan.md`
Spec: `docs/proposal.md` §3.9 (FR-WEB-058–068), `docs/roadmap.md` Phase 11, `docs/manual.md` §3.

Work through the tasks in order. Each task should leave the application in a working state. Run the focused verification for the task before moving on.

---

## Task 1: Add `UserRole`, the `role` column, and role-aware `User` helpers

**Description:** Introduce an enum-backed role on `users` so the application can distinguish customers from administrators. Existing accounts must default to `customer` without a data backfill.

**Acceptance criteria:**
- [ ] `App\Enums\UserRole` exists with `Customer` and `Admin` cases and a `label()` helper.
- [ ] Migration adds `role` to `users`, defaulting to `customer`, with an index; `down()` drops the index and column.
- [ ] `User` casts `role` to `UserRole`, includes it in `#[Fillable]`, exposes `isAdmin()`, and has a `customers()` scope.
- [ ] `UserFactory` defaults to `UserRole::Customer` and has an `admin()` state.
- [ ] Existing customer/auth tests still pass.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Auth tests/Feature/DashboardTest.php`
- [ ] `vendor/bin/pint --dirty --format agent`
- [ ] Manual check: `php artisan migrate:fresh --seed` leaves the demo user as `customer`.

**Dependencies:** None

**Files likely touched:**
- `app/Enums/UserRole.php`
- `database/migrations/2026_12_15_000000_add_role_to_users_table.php`
- `app/Models/User.php`
- `database/factories/UserFactory.php`
- `tests/Feature/Models/UserRoleTest.php`

**Estimated scope:** Small (5 files)

---

## Task 2: Add `AdminAuditLog`, its migration, and the `AdminAuditLogger` service

**Description:** Provide append-only storage for administrative actions. The logger records the acting administrator, action, affected record, safe before/after values, source IP, and timestamp. It must never store passwords, password-replay material, or credentials.

**Acceptance criteria:**
- [ ] Migration creates `admin_audit_logs` with `admin_user_id` (nullable, `nullOnDelete`), `action`, `auditable_type`, `auditable_id`, `changes` JSON, `ip_address`, and `created_at`; includes an index for the morph pair and a `created_at` index.
- [ ] `AdminAuditLog` casts `changes` to an array and exposes `admin()` and `auditable()` relations.
- [ ] `AdminAuditLogger::record(User $admin, string $action, Model $auditable, array $changes = [])` writes one entry and returns it.
- [ ] The logger removes or redacts `password`, `password_confirmation`, `wifi_password_encrypted`, `wifi_password_expires_at`, `remember_token`, `genieacs_password`, `token`, and `api_key` keys at any nesting depth.
- [ ] The logger works in console contexts where no HTTP request exists (IP is `null`).
- [ ] A test proves an entry is written and a nested secret value never appears in `changes`.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Admin/AdminAuditLoggerTest.php`
- [ ] `vendor/bin/pint --dirty --format agent`
- [ ] Manual check: inspect the stored JSON for a seeded audit entry.

**Dependencies:** Task 1

**Files likely touched:**
- `app/Models/AdminAuditLog.php`
- `database/migrations/2026_12_15_000001_create_admin_audit_logs_table.php`
- `app/Services/AdminAuditLogger.php`
- `tests/Feature/Admin/AdminAuditLoggerTest.php`

**Estimated scope:** Medium (4 files)

---

## Task 3: Add `EnsureAdmin`/`EnsureCustomer`, admin routes, and role-based login redirect

**Description:** Protect the `/admin` area with server-side role checks and send each role to the correct landing page after login. The admin route names must match the documented route map.

**Acceptance criteria:**
- [ ] `EnsureAdmin` allows only authenticated users with `role = admin`; everyone else receives 403.
- [ ] `EnsureCustomer` redirects administrators to `admin.dashboard` and lets customers through.
- [ ] `routes/admin.php` exists and is included from `routes/web.php` under `prefix('admin')->name('admin.')`.
- [ ] The admin group uses `auth`, `EnsureActiveAccount`, and `EnsureAdmin`.
- [ ] The customer group uses `auth`, `EnsureActiveAccount`, and `EnsureCustomer`.
- [ ] `AuthController::store()` redirects admins to `admin.dashboard` and customers to `dashboard`, preserving `intended()`.
- [ ] Route names match the manual: `admin.dashboard`, `admin.customers.*`, `admin.routers.*`, `admin.mappings.*`, `admin.requests.*`, `admin.audit-logs.index`.
- [ ] Tests cover guest redirect, customer 403, admin access, admin login redirect, and admin redirect away from customer pages.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Admin/AuthorizationTest.php tests/Feature/Auth`
- [ ] `php artisan route:list --path=admin --except-vendor`
- [ ] `vendor/bin/pint --dirty --format agent`

**Dependencies:** Task 1

**Files likely touched:**
- `app/Http/Middleware/EnsureAdmin.php`
- `app/Http/Middleware/EnsureCustomer.php`
- `routes/admin.php`
- `routes/web.php`
- `app/Http/Controllers/AuthController.php`
- `tests/Feature/Admin/AuthorizationTest.php`

**Estimated scope:** Medium (6 files)

---

## Task 4: Add the admin layout, navigation, and dashboard shell

**Description:** Give administrators a separate, responsive Blade shell that is visually consistent with the customer app but is not part of the PWA. The shell includes admin navigation, logout, flash messages, and a dashboard placeholder page.

**Acceptance criteria:**
- [ ] `layouts/admin.blade.php` exists and does not include `manifest.json`, `resources/js/app.js`, the PWA install prompt, the customer dock, or the customer nav.
- [ ] The layout includes the shared CSS, a responsive admin header/navigation, flash success/error alerts, and a `@yield('content')` area.
- [ ] `components/admin-nav.blade.php` links to Dashboard, Customers, Routers, Parameter mappings, Requests, and Audit log, with active-state handling.
- [ ] `Admin\DashboardController@index` renders `admin.dashboard`.
- [ ] The admin dashboard is reachable at `admin.dashboard` for an active admin.
- [ ] A shell test asserts the admin page is `200`, contains the admin navigation, and does not contain `/manifest.json`.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Admin/AdminShellTest.php`
- [ ] `vendor/bin/pint --dirty --format agent`
- [ ] Manual check: resize the admin shell on mobile and desktop widths.

**Dependencies:** Task 3

**Files likely touched:**
- `resources/views/layouts/admin.blade.php`
- `resources/views/components/admin-nav.blade.php`
- `resources/views/admin/dashboard.blade.php`
- `app/Http/Controllers/Admin/DashboardController.php`
- `tests/Feature/Admin/AdminShellTest.php`

**Estimated scope:** Medium (5 files)

---

## Task 5: Add the `admin:create` provisioning command

**Description:** Provide a one-time Artisan command for creating the first administrator and any later administrators, matching the manual's provisioning guidance.

**Acceptance criteria:**
- [ ] `php artisan admin:create --name=... --email=... --username=... --password=...` creates an active user with `role = admin`.
- [ ] Missing options are prompted for interactively; the password input is hidden.
- [ ] Duplicate email or username fails with a clear validation message.
- [ ] The command reports success without printing the password.
- [ ] A test creates an admin through the command and asserts role, status, and login eligibility.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Admin/CreateAdminUserTest.php`
- [ ] `php artisan admin:create --help`
- [ ] `vendor/bin/pint --dirty --format agent`

**Dependencies:** Task 1

**Files likely touched:**
- `app/Console/Commands/CreateAdminUser.php`
- `tests/Feature/Admin/CreateAdminUserTest.php`

**Estimated scope:** Small (2 files)

---

## Checkpoint: Foundation

- [ ] All Phase 1 tests pass.
- [ ] Guest `/admin` redirects to login; customer `/admin` returns 403; admin `/admin` returns 200.
- [ ] Admin login lands on `/admin`; admin visits to `/dashboard` redirect to `/admin`.
- [ ] `admin:create` works non-interactively.
- [ ] Pint and PHPStan pass for changed files.
- [ ] Review the foundation with a human before building feature slices.

---

## Task 6: Build dashboard summary counts and recent failures

**Description:** Replace the dashboard placeholder with the operational summary required by FR-WEB-059.

**Acceptance criteria:**
- [ ] Shows total customers and customers by status.
- [ ] Shows total routers and routers by status.
- [ ] Shows configuration requests by status.
- [ ] Shows the most recent failed and timed-out requests requiring attention, with customer and router context.
- [ ] Counts use grouped aggregate queries; the recent-failure list eager-loads `user` and `router`.
- [ ] The page links to the filtered request list where useful.
- [ ] A test seeds a known mix of data and asserts the displayed counts and recent failures.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Admin/AdminDashboardTest.php`
- [ ] `vendor/bin/pint --dirty --format agent`
- [ ] Manual check: compare dashboard counts with `php artisan tinker` queries.

**Dependencies:** Tasks 2, 4

**Files likely touched:**
- `app/Http/Controllers/Admin/DashboardController.php`
- `resources/views/admin/dashboard.blade.php`
- `tests/Feature/Admin/AdminDashboardTest.php`

**Estimated scope:** Medium (3 files)

---

## Checkpoint: Dashboard

- [ ] Summary counts match seeded data.
- [ ] Recent failures show customer and router context.
- [ ] No N+1 query regression (assert a bounded query count if practical).
- [ ] Review the dashboard with a human.

---

## Task 7: Build the cross-customer request list, filters, and detail page

**Description:** Let administrators monitor all Wi-Fi configuration requests without exposing password-replay fields.

**Acceptance criteria:**
- [ ] `GET /admin/requests` lists requests across all customers, paginated, newest first.
- [ ] Filters support status, customer, router, date from, date to, and SSID search; filters are validated and preserved in pagination links.
- [ ] Each row shows request ID, customer, router, requested SSID, status, submitted time, completed time, and attempts.
- [ ] `GET /admin/requests/{wifiChangeRequest}` shows the request detail, customer-safe error message, and timestamps.
- [ ] Both queries select `WifiChangeRequest::SAFE_COLUMNS` and eager-load `user` and `router`.
- [ ] The views never render `wifi_password_encrypted` or `wifi_password_expires_at`.
- [ ] A test asserts cross-customer visibility and that a seeded secret password does not appear in either response.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Admin/AdminRequestMonitoringTest.php`
- [ ] `vendor/bin/pint --dirty --format agent`
- [ ] Manual check: filter by each status and by a customer/router.

**Dependencies:** Tasks 3, 4

**Files likely touched:**
- `app/Http/Controllers/Admin/WifiRequestController.php`
- `app/Http/Requests/Admin/FilterWifiRequestsRequest.php`
- `resources/views/admin/requests/index.blade.php`
- `resources/views/admin/requests/show.blade.php`
- `tests/Feature/Admin/AdminRequestMonitoringTest.php`

**Estimated scope:** Medium (5 files)

---

## Task 8: Add the retry count column, model state helpers, and service transition

**Description:** Prepare the domain layer for administrator retries. Retry is supported only for failed/timed-out requests that already have a GenieACS task ID and have not exhausted the retry cap.

**Acceptance criteria:**
- [ ] Migration adds `admin_retry_count` (unsigned integer, default 0) to `wifi_change_requests`.
- [ ] `WifiChangeRequest` casts `admin_retry_count` to integer and exposes `isRetryable(): bool`.
- [ ] `isRetryable()` requires status `Failed` or `TimedOut`, a non-empty `genieacs_task_id`, and `admin_retry_count < retryLimit()`.
- [ ] `WifiConfigurationService::markRetried()` atomically transitions from `Failed`/`TimedOut` to `Processing`, sets `submitted_at = now()`, clears `completed_at` and `error_message`, resets `attempts` to 0, and increments `admin_retry_count`.
- [ ] `markRetried()` returns `false` for non-retryable or concurrently changed requests.
- [ ] The retry limit comes from `config('genieacs.admin_retry_limit', 3)`.
- [ ] Tests cover the successful transition and each rejection path.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Admin/WifiRequestRetryStateTest.php`
- [ ] `vendor/bin/pint --dirty --format agent`

**Dependencies:** Task 7

**Files likely touched:**
- `database/migrations/2026_12_15_000002_add_admin_retry_count_to_wifi_change_requests_table.php`
- `app/Models/WifiChangeRequest.php`
- `app/Services/WifiConfigurationService.php`
- `config/genieacs.php`
- `tests/Feature/Admin/WifiRequestRetryStateTest.php`

**Estimated scope:** Medium (5 files)

---

## Task 9: Add the retry endpoint, UI, audit entry, and queue dispatch

**Description:** Expose the retry action to administrators and wire it into the existing GenieACS task and monitoring workflow.

**Acceptance criteria:**
- [ ] `POST /admin/requests/{wifiChangeRequest}/retry` is protected by the admin middleware group.
- [ ] The action rejects non-retryable requests with a field-specific or flash error and changes nothing.
- [ ] For a retryable request, the action calls `GenieAcsService::retryTask($taskId)`, then `WifiConfigurationService::markRetried()`, writes an audit entry, and dispatches `MonitorGenieAcsTask`.
- [ ] A GenieACS exception leaves the request in its prior state and shows a customer-safe error; no internal details or credentials are displayed.
- [ ] The detail page shows a Retry button only for retryable requests and explains why Retry is unavailable otherwise.
- [ ] No password is read, displayed, or logged.
- [ ] Tests cover success, rejection without a task ID, rejection over the retry cap, GenieACS failure, and the audit entry.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Admin/AdminRequestRetryTest.php`
- [ ] `vendor/bin/pint --dirty --format agent`
- [ ] Manual check with the mock driver: retry a failed request and watch it return to Processing.

**Dependencies:** Task 8

**Files likely touched:**
- `app/Http/Controllers/Admin/WifiRequestController.php`
- `resources/views/admin/requests/show.blade.php`
- `tests/Feature/Admin/AdminRequestRetryTest.php`

**Estimated scope:** Medium (3 files)

---

## Checkpoint: Request Monitoring and Retry

- [ ] Request filters and detail work across customers.
- [ ] No request page exposes password-replay fields.
- [ ] Retry succeeds for a failed request with a task ID.
- [ ] Retry is rejected without a task ID and after the cap.
- [ ] Retry and rejection paths are audited without secrets.
- [ ] Review the retry behaviour with a human; this is the highest-risk slice.

---

## Task 10: Build customer list, search, and status management

**Description:** Let administrators find customer accounts and suspend, deactivate, or reactivate them.

**Acceptance criteria:**
- [ ] `GET /admin/customers` lists only `role = customer` accounts, paginated.
- [ ] Search matches name, email, username, and ISP customer ID; a status filter is supported.
- [ ] Each row shows name, username, email, ISP customer ID, status, and actions.
- [ ] `PATCH /admin/customers/{user}/status` updates only customer accounts and validates the status enum.
- [ ] Status changes are recorded in the audit log with before/after values.
- [ ] Admin accounts are not listed and cannot be targeted through these routes.
- [ ] Tests cover search, filtering, status changes, audit entries, and admin-account exclusion.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Admin/AdminCustomerIndexTest.php`
- [ ] `vendor/bin/pint --dirty --format agent`
- [ ] Manual check: suspend and reactivate a seeded customer.

**Dependencies:** Tasks 2, 4

**Files likely touched:**
- `app/Http/Controllers/Admin/CustomerController.php`
- `app/Http/Requests/Admin/UpdateCustomerStatusRequest.php`
- `resources/views/admin/customers/index.blade.php`
- `tests/Feature/Admin/AdminCustomerIndexTest.php`

**Estimated scope:** Medium (4 files)

---

## Task 11: Build customer create and edit

**Description:** Let administrators create customer accounts and update their non-secret profile details.

**Acceptance criteria:**
- [ ] `GET /admin/customers/create` and `GET /admin/customers/{user}/edit` render a shared customer form.
- [ ] `POST /admin/customers` creates a `role = customer` account with a hashed password.
- [ ] `PATCH /admin/customers/{user}` updates name, email, username, ISP customer ID, and status, ignoring the current record in uniqueness rules.
- [ ] Validation provides field-specific errors for required fields, uniqueness, username format, email format, password length/confirmation, and status.
- [ ] Create and update are transactional with their audit entries.
- [ ] Audit changes include only safe profile fields; passwords are never recorded.
- [ ] Tests cover create, update, validation, audit entries, and rejection of admin-account edits.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Admin/AdminCustomerFormTest.php`
- [ ] `vendor/bin/pint --dirty --format agent`
- [ ] Manual check: create a customer, edit it, and sign in as that customer.

**Dependencies:** Task 10

**Files likely touched:**
- `app/Http/Controllers/Admin/CustomerController.php`
- `app/Http/Requests/Admin/StoreCustomerRequest.php`
- `app/Http/Requests/Admin/UpdateCustomerRequest.php`
- `resources/views/admin/customers/form.blade.php`
- `tests/Feature/Admin/AdminCustomerFormTest.php`

**Estimated scope:** Medium (5 files)

---

## Task 12: Build customer password reset

**Description:** Let administrators set a new temporary password for a customer without exposing the password afterwards.

**Acceptance criteria:**
- [ ] The customer edit page includes a reset-password form.
- [ ] `PATCH /admin/customers/{user}/password` validates `password` (minimum 8, confirmed) and updates the hashed password.
- [ ] The action is recorded in the audit log as `customer.password_reset` with no password value.
- [ ] The response redirects with a success message and never displays the password.
- [ ] Admin accounts cannot be targeted.
- [ ] Tests cover the reset, validation, audit redaction, and admin-account rejection.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Admin/AdminCustomerPasswordResetTest.php`
- [ ] `vendor/bin/pint --dirty --format agent`
- [ ] Manual check: reset a customer password and sign in with it.

**Dependencies:** Task 11

**Files likely touched:**
- `app/Http/Controllers/Admin/CustomerController.php`
- `app/Http/Requests/Admin/ResetCustomerPasswordRequest.php`
- `resources/views/admin/customers/form.blade.php`
- `tests/Feature/Admin/AdminCustomerPasswordResetTest.php`

**Estimated scope:** Small (4 files)

---

## Checkpoint: Customer Management

- [ ] Administrators can search, filter, create, edit, suspend, reactivate, and reset customers.
- [ ] Customer actions create audit entries without secrets.
- [ ] Admin accounts are excluded from customer management.
- [ ] Customer login and customer-facing pages still work.
- [ ] Review the customer flows with a human.

---

## Task 13: Build router list and search

**Description:** Let administrators find routers by device metadata or assigned customer.

**Acceptance criteria:**
- [ ] `GET /admin/routers` lists routers with their assigned customer, paginated.
- [ ] Search matches GenieACS device ID, serial number, MAC address, manufacturer, model, and customer name/username/ISP customer ID.
- [ ] A management-status filter is supported.
- [ ] Each row shows device ID, serial, MAC, manufacturer/model, firmware, status, customer, and actions.
- [ ] The list eager-loads `user`.
- [ ] Tests cover listing, each search dimension, status filtering, and admin-only access.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Admin/AdminRouterIndexTest.php`
- [ ] `vendor/bin/pint --dirty --format agent`
- [ ] Manual check: search by serial number and by customer name.

**Dependencies:** Tasks 2, 4

**Files likely touched:**
- `app/Http/Controllers/Admin/RouterController.php`
- `resources/views/admin/routers/index.blade.php`
- `tests/Feature/Admin/AdminRouterIndexTest.php`

**Estimated scope:** Medium (3 files)

---

## Task 14: Build router create, edit, and reassignment

**Description:** Let administrators assign routers to customers and maintain router metadata and management status.

**Acceptance criteria:**
- [ ] `GET /admin/routers/create` and `GET /admin/routers/{router}/edit` render a shared router form.
- [ ] `POST /admin/routers` creates a router assigned to an existing customer (`role = customer`).
- [ ] `PATCH /admin/routers/{router}` updates the owner and metadata, including `genieacs_device_id`, serial, MAC, manufacturer, model, firmware, and status.
- [ ] Validation rejects non-customer owners, invalid MAC addresses, missing device IDs, and invalid statuses with field-specific errors.
- [ ] Reassignment is audited distinctly as `router.reassigned`; other updates are `router.updated`.
- [ ] Audit changes include only safe router fields.
- [ ] Tests cover create, metadata update, reassignment, validation, and audit entries.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Admin/AdminRouterFormTest.php`
- [ ] `vendor/bin/pint --dirty --format agent`
- [ ] Manual check: create a router, reassign it, and confirm the customer dashboard changes.

**Dependencies:** Task 13

**Files likely touched:**
- `app/Http/Controllers/Admin/RouterController.php`
- `app/Http/Requests/Admin/StoreRouterRequest.php`
- `app/Http/Requests/Admin/UpdateRouterRequest.php`
- `resources/views/admin/routers/form.blade.php`
- `tests/Feature/Admin/AdminRouterFormTest.php`

**Estimated scope:** Medium (5 files)

---

## Checkpoint: Router Management

- [ ] Administrators can search routers by every documented field.
- [ ] Routers can be created, edited, and reassigned.
- [ ] Router changes are audited.
- [ ] Customer dashboard reflects assignment changes.
- [ ] Review the router flows with a human.

---

## Task 15: Build mapping list, search, and enable/disable

**Description:** Let administrators inspect router parameter mappings and toggle their availability.

**Acceptance criteria:**
- [ ] `GET /admin/parameter-mappings` lists mappings, paginated.
- [ ] Search matches manufacturer and model; an enabled filter is supported.
- [ ] Each row shows manufacturer, model, firmware, data model, SSID/password parameter paths, and enabled state.
- [ ] `PATCH /admin/parameter-mappings/{mapping}/toggle` flips `enabled` and records an audit entry with before/after state.
- [ ] `RouterParameterMapping` includes `data_model` in `#[Fillable]` and a test covers mass assignment.
- [ ] Tests cover listing, search, filtering, toggling, and audit entries.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Admin/AdminMappingIndexTest.php`
- [ ] `vendor/bin/pint --dirty --format agent`
- [ ] Manual check: disable a mapping and confirm a customer router no longer resolves it.

**Dependencies:** Tasks 2, 4

**Files likely touched:**
- `app/Http/Controllers/Admin/RouterParameterMappingController.php`
- `resources/views/admin/parameter-mappings/index.blade.php`
- `app/Models/RouterParameterMapping.php`
- `tests/Feature/Admin/AdminMappingIndexTest.php`

**Estimated scope:** Medium (4 files)

---

## Task 16: Build mapping create and edit, including `data_model`

**Description:** Let administrators register and update the SSID/password parameter paths for a manufacturer, model, and optional firmware.

**Acceptance criteria:**
- [ ] `GET /admin/parameter-mappings/create` and `GET /admin/parameter-mappings/{mapping}/edit` render a shared mapping form.
- [ ] `POST /admin/parameter-mappings` creates a mapping.
- [ ] `PATCH /admin/parameter-mappings/{mapping}` updates manufacturer, model, firmware, data model, SSID parameter, password parameter, and enabled state.
- [ ] Validation requires manufacturer, model, `data_model` in `TR-098`/`TR-181`, and both parameter paths; firmware is optional.
- [ ] Create and update are audited with safe values.
- [ ] Tests cover create, update, validation, and audit entries.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Admin/AdminMappingFormTest.php`
- [ ] `vendor/bin/pint --dirty --format agent`
- [ ] Manual check: create a fallback mapping with a null firmware and confirm a matching router resolves it.

**Dependencies:** Task 15

**Files likely touched:**
- `app/Http/Controllers/Admin/RouterParameterMappingController.php`
- `app/Http/Requests/Admin/StoreRouterParameterMappingRequest.php`
- `app/Http/Requests/Admin/UpdateRouterParameterMappingRequest.php`
- `resources/views/admin/parameter-mappings/form.blade.php`
- `tests/Feature/Admin/AdminMappingFormTest.php`

**Estimated scope:** Medium (5 files)

---

## Checkpoint: Parameter Mapping Management

- [ ] Administrators can search, create, edit, enable, and disable mappings.
- [ ] `data_model` is editable and persisted.
- [ ] Mapping changes are audited.
- [ ] Customer Wi-Fi settings resolve the expected mapping.
- [ ] Review the mapping flows with a human.

---

## Task 17: Build the audit log viewer

**Description:** Let administrators review administrative actions without exposing secrets.

**Acceptance criteria:**
- [ ] `GET /admin/audit-logs` lists entries newest first, paginated.
- [ ] Each row shows timestamp, acting administrator, action, affected record type/ID, and source IP.
- [ ] An expandable details area shows the sanitized `changes` JSON.
- [ ] Optional filters for administrator, action, and date range are supported.
- [ ] The page never displays passwords, replay secrets, or GenieACS credentials.
- [ ] Tests cover listing, filtering, and absence of seeded secrets.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/Admin/AdminAuditLogIndexTest.php`
- [ ] `vendor/bin/pint --dirty --format agent`
- [ ] Manual check: perform a customer update and confirm the entry appears.

**Dependencies:** Task 2; audit entries from Tasks 9–16

**Files likely touched:**
- `app/Http/Controllers/Admin/AuditLogController.php`
- `resources/views/admin/audit-logs/index.blade.php`
- `tests/Feature/Admin/AdminAuditLogIndexTest.php`

**Estimated scope:** Medium (3 files)

---

## Task 18: Exclude `/admin` from the service worker and verify the admin shell is PWA-free

**Description:** Ensure an installed customer PWA does not intercept or cache administrator pages, and that the admin shell cannot be installed as part of the customer PWA.

**Acceptance criteria:**
- [ ] `public/service-worker.js` returns early for any request whose pathname starts with `/admin`.
- [ ] The service worker cache version is bumped so existing installations update.
- [ ] The admin layout contains no `manifest.json` link, no `resources/js/app.js`, and no PWA install prompt.
- [ ] Tests assert the service worker contains the `/admin` exclusion and the admin page does not contain the manifest link.
- [ ] Existing PWA shell tests still pass.

**Verification:**
- [ ] `php artisan test --compact tests/Feature/PwaShellTest.php tests/Feature/Admin/AdminShellTest.php`
- [ ] `npm run build`
- [ ] Manual check: in a browser with the customer PWA installed, navigate to `/admin` and confirm no offline fallback or cached admin HTML is served.

**Dependencies:** Task 4

**Files likely touched:**
- `public/service-worker.js`
- `tests/Feature/PwaShellTest.php`
- `tests/Feature/Admin/AdminShellTest.php`

**Estimated scope:** Small (3 files)

---

## Task 19: Final security review, regression tests, and full verification

**Description:** Close out the feature with a focused security review and the repository's full verification suite.

**Acceptance criteria:**
- [ ] Every admin route is covered by an authorization test.
- [ ] Every admin page is tested for absence of password/replay/credential values.
- [ ] Audit entries exist for every mutating admin action.
- [ ] Retry tests cover success, unsupported request, cap exceeded, and GenieACS failure.
- [ ] The admin shell and service worker exclusion are covered.
- [ ] `docs/issues.md` §3.9 status is updated to reflect implementation (tracking only; no new documentation files).
- [ ] The full suite, Pint, PHPStan, and frontend build pass.
- [ ] A manual end-to-end walkthrough is completed with the mock GenieACS driver.

**Verification:**
- [ ] `php artisan test --compact`
- [ ] `vendor/bin/pint --dirty --format agent`
- [ ] `vendor/bin/phpstan analyse --memory-limit=1G`
- [ ] `npm run build`
- [ ] Manual check: admin login, dashboard, customer CRUD, router CRUD, mapping CRUD, request filter, retry, audit review, customer login.

**Dependencies:** All prior tasks

**Files likely touched:**
- `tests/Feature/Admin/*`
- `docs/issues.md`
- Any admin view or controller needing a security fix found during review

**Estimated scope:** Medium (4+ files, mostly tests)

---

## Checkpoint: Complete

- [ ] All acceptance criteria above are met.
- [ ] Full verification suite passes.
- [ ] Manual admin and customer flows work end-to-end.
- [ ] Human review and sign-off completed.
