# Implementation Plan: ISP Administrator Dashboard

Source spec: `docs/proposal.md` §3.9 (FR-WEB-058–068), `docs/roadmap.md` Phase 11, `docs/manual.md` §3.

## Overview

Add a role-protected administrator area at `/admin` for ISP staff. Administrators will be able to see operational summary counts, manage customer accounts and their statuses, assign and maintain routers, manage router parameter mappings, monitor configuration requests across all customers, retry supported failed requests, and review an append-only audit log.

The customer-facing PWA and its routes must remain unchanged. The admin area is a separate Blade shell, excluded from the PWA manifest and service-worker scope, and must never expose Wi-Fi passwords, password-replay material, or GenieACS credentials.

## Current State

The application already has most of the domain model the admin area needs:

- `User` has `isp_customer_id`, `username`, and an `AccountStatus` enum, but no `role`.
- `AuthController` authenticates by username or email, rejects non-active accounts, and redirects to `dashboard`.
- `EnsureActiveAccount` logs out non-active users.
- `Router`, `RouterParameterMapping`, and `WifiChangeRequest` models and factories exist.
- `WifiChangeRequest::SAFE_COLUMNS` and `#[Hidden]` already exclude password-replay fields.
- `GenieAcsService::retryTask()` exists but has no application caller.
- `WifiConfigurationService` owns status transitions but has no retry transition.
- `MonitorGenieAcsTask` derives its deadline from `submitted_at`, so a retry must refresh that timestamp.
- The customer layout loads `manifest.json` and `resources/js/app.js`; the latter registers the service worker at scope `/`.
- `docs/manual.md` already defines the intended `/admin` route map, route names, and behaviours.

## Architecture Decisions

1. **Role is an enum-backed column on `users`.**
   Add `UserRole` (`customer`, `admin`) and a `role` string column defaulting to `customer` with an index. Existing rows become customers automatically. Keep `status` as the account-eligibility concern and `role` as the authorization concern.

2. **Administrators use the existing login page.**
   After authentication, redirect by role: admins to `admin.dashboard`, customers to `dashboard`. Protect `/admin` with `auth`, `EnsureActiveAccount`, and a new `EnsureAdmin` middleware that aborts with 403 for authenticated non-admins. Add `EnsureCustomer` to the customer route group so admins are redirected away from customer-only pages, matching the manual.

3. **Admin routes live in `routes/admin.php`.**
   Include that file from `routes/web.php` under a single `prefix('admin')->name('admin.')` group. Use the route names documented in `docs/manual.md` so the manual, tests, and implementation stay aligned.

4. **The admin area gets its own Blade shell.**
   `layouts/admin.blade.php` will not include `manifest.json`, `resources/js/app.js`, the PWA install prompt, the customer dock, or the customer nav. It will include only the shared CSS and, if needed, Livewire styles/scripts for form components. The service worker will also skip `/admin` requests and its cache version will be bumped so existing installations pick up the change.

5. **Audit logging is append-only and secret-safe.**
   Add `admin_audit_logs` and an `AdminAuditLogger` service. Controllers pass only the safe before/after values they intend to record. The logger also removes known secret keys (`password`, `password_confirmation`, `wifi_password_encrypted`, `wifi_password_expires_at`, `remember_token`, `genieacs_password`, tokens) as a defence in depth. There is no delete or edit UI.

6. **Admin retry reuses the GenieACS task, not the stored password.**
   A request is retryable only when it is `Failed` or `TimedOut`, has a non-empty `genieacs_task_id`, and has not exhausted an admin retry cap. Retry calls `GenieAcsService::retryTask()`, transitions the request back to `Processing`, refreshes `submitted_at`, resets `attempts`, clears `completed_at`/`error_message`, increments `admin_retry_count`, and dispatches `MonitorGenieAcsTask`. No password is read, displayed, or logged. Requests that failed before submission have no task and are not retryable; the UI explains why.

7. **Customer management only manages customers.**
   Customer routes query `User::customers()` and route-model-bind through that scope, so an admin cannot edit another admin or accidentally change a role from this UI. Administrator accounts are provisioned through a new `admin:create` Artisan command, matching `docs/manual.md` §4.1. Password reset means an administrator sets a new temporary password; it is never displayed back.

8. **Use existing conventions.**
   Blade + daisyUI, Pest feature tests, Form Requests for validation, named routes, `WifiChangeRequest::SAFE_COLUMNS` for request reads, eager loading, and pagination with `withQueryString()`. No new frontend framework or package is needed.

## Task List

Detailed acceptance criteria, file lists, and verification steps are in `tasks/todo.md`.

### Phase 1: Foundation

- [x] Task 1: Add `UserRole`, the `role` column, and role-aware `User` helpers/factory state
- [x] Task 2: Add `AdminAuditLog`, its migration, and the `AdminAuditLogger` service
- [x] Task 3: Add `EnsureAdmin`/`EnsureCustomer`, admin routes, and role-based login redirect
- [x] Task 4: Add the admin layout, navigation, and dashboard shell
- [x] Task 5: Add the `admin:create` provisioning command

### Checkpoint: Foundation

- [x] Guest requests to `/admin` redirect to login
- [x] Customer requests to `/admin` return 403
- [x] An active admin can log in, is redirected to `/admin`, and sees the shell
- [x] `admin:create` creates an active admin account
- [x] Focused tests, Pint, and PHPStan pass for the changed files

### Phase 2: Dashboard

- [x] Task 6: Build dashboard summary counts and recent failures

### Checkpoint: Dashboard

- [x] Summary counts match seeded data
- [x] Recent failed/timed-out requests are listed with customer and router context
- [x] Dashboard uses aggregate queries and eager loading; no N+1 regression

### Phase 3: Request Monitoring and Retry (highest risk)

- [x] Task 7: Build the cross-customer request list, filters, and detail page
- [x] Task 8: Add the retry count column, model state helpers, and service transition
- [x] Task 9: Add the retry endpoint, UI, audit entry, and queue dispatch

### Checkpoint: Request Monitoring and Retry

- [x] Administrators can filter by status, customer, router, and date
- [x] Request detail never exposes password-replay fields
- [x] A failed request with a task ID can be retried and re-enters the queue
- [x] Requests without a task ID, or over the retry cap, cannot be retried
- [x] Retry and its rejection paths are audited without secrets

### Phase 4: Customer Management

- [x] Task 10: Build customer list, search, and status management
- [x] Task 11: Build customer create and edit
- [x] Task 12: Build customer password reset

### Checkpoint: Customer Management

- [x] Administrators can search customers and change account status
- [x] Administrators can create and update customer accounts
- [x] Password reset works and never records the password
- [x] Admin accounts cannot be edited or suspended through customer routes

### Phase 5: Router Management

- [x] Task 13: Build router list and search
- [x] Task 14: Build router create, edit, and reassignment

### Checkpoint: Router Management

- [x] Administrators can search routers by device, serial, MAC, model, or customer
- [x] Routers can be assigned and reassigned between customers
- [x] Router metadata and management status can be updated
- [x] Router changes are audited

### Phase 6: Parameter Mapping Management

- [x] Task 15: Build mapping list, search, and enable/disable
- [x] Task 16: Build mapping create and edit, including `data_model`

### Checkpoint: Parameter Mapping Management

- [x] Administrators can search mappings and toggle enabled state
- [x] Mappings can be created and updated with SSID/password parameter paths
- [x] `data_model` is persisted and editable
- [x] Mapping changes are audited

### Phase 7: Audit and Hardening

- [x] Task 17: Build the audit log viewer
- [x] Task 18: Exclude `/admin` from the service worker and verify the admin shell is PWA-free
- [x] Task 19: Final security review, regression tests, and full verification suite

### Checkpoint: Complete

- [ ] All acceptance criteria in `tasks/todo.md` are met
- [x] `php artisan test --compact` passes
- [x] `vendor/bin/pint --dirty --format agent` passes
- [x] `vendor/bin/phpstan analyse --memory-limit=1G` passes
- [x] `npm run build` succeeds
- [ ] Manual admin flow works end-to-end with mock GenieACS
- [ ] Human review and approval before implementation begins

## Dependency Graph

```mermaid
graph TD
    T1[1 Roles] --> T2[2 Audit log]
    T1 --> T3[3 Auth and routes]
    T3 --> T4[4 Admin shell]
    T1 --> T5[5 admin:create]
    T2 --> T6[6 Dashboard summary]
    T4 --> T6
    T3 --> T7[7 Request list and detail]
    T7 --> T8[8 Retry backend]
    T8 --> T9[9 Retry UI]
    T2 --> T10[10 Customer list and status]
    T4 --> T10
    T10 --> T11[11 Customer create and edit]
    T11 --> T12[12 Password reset]
    T2 --> T13[13 Router list]
    T4 --> T13
    T13 --> T14[14 Router create and edit]
    T2 --> T15[15 Mapping list and toggle]
    T4 --> T15
    T15 --> T16[16 Mapping create and edit]
    T2 --> T17[17 Audit viewer]
    T4 --> T18[18 PWA exclusion]
    T9 --> T19[19 Final hardening]
    T12 --> T19
    T14 --> T19
    T16 --> T19
    T17 --> T19
    T18 --> T19
```

## Parallelization Opportunities

After Tasks 1–4 are complete, these slices are largely independent:

- Task 5 (provisioning command) can run in parallel with any feature slice.
- Task 6 (dashboard) can run in parallel with Tasks 7–16 once the audit/logger and shell are stable.
- Customer, router, and mapping slices touch separate controllers, requests, views, and tests and can run in parallel.

Shared write scope to coordinate:

- `routes/admin.php` is the one file every feature slice needs to edit. Either add all route stubs in Task 3 and fill in controllers later, or serialize route additions.
- `app/Services/WifiConfigurationService.php` is shared by the retry slice; avoid editing it from another slice.
- `resources/views/layouts/admin.blade.php` and `components/admin-nav.blade.php` are shared by all admin pages; finish Task 4 before parallel UI work.

## Risks and Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Retry semantics are ambiguous; passwords are intentionally unavailable after a request reaches a terminal state | High | Retry only requests with a GenieACS task ID via `retryTask()`; never read or log a password; cap retries; hide unsupported retries; document the limitation. |
| Audit log leaks a password, replay secret, or credential | High | Controllers pass allow-listed values; `AdminAuditLogger` also redacts known secret keys; tests assert secrets never appear. |
| Admin pages are controlled by the customer service worker or installable as part of the PWA | Medium | Separate admin layout with no manifest or `app.js`; service worker returns early for `/admin`; bump cache version; add a test. |
| Customer data leaks through admin filters or route binding | High | Scope customer routes through `User::customers()`; eager-load relations; select only `SAFE_COLUMNS` for requests; never render password fields. |
| Retry request times out immediately because `MonitorGenieAcsTask` uses `submitted_at` | Medium | Reset `submitted_at` and `attempts` during the retry transition; add a test that the monitor does not immediately time out. |
| Dashboard becomes slow or triggers N+1 queries | Medium | Use grouped aggregate queries, eager-load `user`/`router`, paginate lists, and add a query-count assertion. |
| Existing customers are accidentally promoted or demoted | Low | `role` defaults to `customer`; the admin UI only manages customers; roles are not mass-assignable from customer forms. |
| Admin lockout after deployment | Medium | Provide `admin:create`; require `status = active`; do not expose admin deletion or role changes in the UI. |
| Route ordering or binding conflicts (`/customers/create` vs `{user}`) | Low | Register static routes before wildcard routes; verify with `php artisan route:list --path=admin`. |
| Existing customer tests break when `EnsureCustomer` is added | Low | Customers are unaffected; add explicit admin-redirect tests and run the existing auth/dashboard suites. |
| `RouterParameterMapping::data_model` is not currently fillable | Low | Add it to `#[Fillable]` in the mapping slice and cover it with a model/form test. |

## Open Questions

These have recommended defaults; implementation can proceed unless the user chooses otherwise.

1. **Retry semantics.** Recommended: retry the existing GenieACS task for failed/timed-out requests that have a `genieacs_task_id`. Alternative: create a new customer submission, which would require re-entering a password and would change the privacy model. Confirm the recommended option.
2. **Admin account creation.** Recommended: customers only in the UI; administrators are created with `admin:create`. The manual says subsequent admin accounts can be created from the dashboard, but the documented route map only has customer management. Confirm.
3. **Password reset UX.** Recommended: an administrator sets a new temporary password and communicates it through the normal secure channel. Alternative: generate and display a one-time password. Confirm.
4. **Admin retry cap.** Recommended: default 3 admin retries per request, configurable through `config/genieacs.php`. Confirm the value.
5. **Admin access to customer pages.** Recommended: redirect admins to `/admin` via `EnsureCustomer`, matching `docs/manual.md` Appendix A. Alternative: allow read-only access. Confirm.

## Definition of Done

- Every task in `tasks/todo.md` is checked off.
- Admin routes are protected by `auth`, `EnsureActiveAccount`, and `EnsureAdmin`.
- Customers receive 403 on admin routes; guests are redirected to login.
- Admin pages never expose Wi-Fi passwords, password-replay fields, or GenieACS credentials.
- Audit entries are created for every administrative data change and contain no secrets.
- Retry respects the request state, task ID, retry cap, queue workflow, and audit requirements.
- Admin pages are excluded from the PWA manifest and service-worker scope.
- The focused tests, full test suite, Pint, PHPStan, and frontend build all pass.
- The human has reviewed and approved this plan before implementation starts.
