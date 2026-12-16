# Implementation Plan: Verify and Resolve `docs/issues.md`

Source spec: `docs/issues.md` (audit input), `docs/proposal.md` (SRS), `docs/roadmap.md`, `docs/manual.md`

## Overview

This plan first verifies every open and "fixed" claim in `docs/issues.md` against the current codebase, then addresses the issues that are still valid. The verification found that most of the previously fixed items are genuinely fixed, but several claims are stale or inaccurate, and a few items marked fixed still have residual defects (job timeout vs. HTTP timeout, monitor deadline boundary, and the GenieACS NBI client shape). The plan also closes the remaining SRS gaps: device-list NBI operation, router-specific validation restrictions, pending router-availability messaging, MAC address display, Wi-Fi submission throttling, backup procedure, and manual PWA verification.

No application code has been changed during planning. This document and `tasks/todo.md` are the only outputs.

## Verification Findings

### Section 1 — SRS gaps

| Issue | Verdict | Evidence | Action |
|---|---|---|---|
| NBI "Retrieve devices" `GET /devices` missing | **Valid** | `GenieAcsClient` has no list operation; only `getDevice`, `getWifiSettings`, `changeWifiSettings`, `getTask`, `retryTask`. | Task 9 |
| NBI "Retry task" implemented | **Verified fixed** | `retryTask()` exists in contract, API client, mock, and service; used by `Admin\WifiRequestController::retry()`. | None |
| Router-specific parameter restrictions missing | **Valid** | `RouterParameterMapping` has only parameter paths and `enabled`; `ChangeWifiRequest` applies global rules only. | Tasks 18–20 |
| SSID length has no `min` | **Not a defect as stated** | IEEE 802.11 allows 1–32 octets; `docs/manual.md` documents only max 32. `required` already rejects empty strings. | Add explicit `min:1` and per-router min/max in Tasks 18–20; document the decision. |
| FR-WEB-034 pending router-availability message missing | **Valid** | `WifiRequestStatus::customerDescription()` for `Pending` says only "We will start updating your Wi-Fi soon." | Task 16 |
| Account/Profile is a placeholder | **Stale / invalid** | `resources/views/account/show.blade.php` now shows name and customer number; only `docs/manual.md` §2.8 still calls it a placeholder. | Task 17 and Task 24 |
| `mac_address` never displayed | **Valid** | `resources/views/components/router-details.blade.php` has no MAC address row. | Task 15 |
| `POST /wifi/settings` has no route-level throttle | **Valid** | Only `throttle:login` exists in `routes/web.php`; `AppServiceProvider` defines only the `login` limiter. | Task 5 |
| §7.3 statuses reflect execution state / sweeper | **Verified fixed** | `SweepStaleWifiRequests` exists and is scheduled in `bootstrap/app.php` (`everyMinute`, `withoutOverlapping`, `onOneServer`); tests cover it. The issue's wording about `routes/console.php` is inaccurate because the schedule lives in `bootstrap/app.php`. | Update `docs/issues.md` in Task 24 |
| §10.6 Backup and recovery missing | **Valid** | No backup command or schedule exists; only `docs/manual.md` §4.5 describes manual copying. | Task 21 |
| §9.3 Manual PWA device testing outstanding | **Valid (manual)** | No recorded device-test checklist/results. | Task 22 |
| §3.9 Administrator dashboard implemented | **Verified fixed** | `/admin` routes, middleware, controllers, views, and tests exist. `docs/roadmap.md` Phase 11 still says "Planned". | Update roadmap in Task 24 |

### Section 2 — Conflicting implementations

| Issue | Verdict | Evidence | Action |
|---|---|---|---|
| 2.1 Cross-tenant rate-limit leak | **Verified fixed** | `ChangeWifiRequest` wraps both branches in a closure; regression test exists. | None |
| 2.2 Job dispatched inside transaction | **Verified fixed** | `WifiController::store()` uses `->afterCommit()`; test asserts it. | None |
| 2.3 Password toggle non-functional | **Verified fixed** | `layouts/app.blade.php` includes `@livewireStyles` and `@livewireScripts`; toggle test asserts the script. | None |
| 2.4 Page titles never render | **Verified fixed** | Layout uses `@yield('title', ...)`; `PageTitleTest` covers it. | None |
| 2.5 Retry policy can never complete | **Partially fixed** | Deadline is now derived from the retry budget, but the final attempt at the deadline marks `TimedOut` before polling, so a task that completes at the boundary is missed. | Task 2 |
| 2.6 Two competing retry mechanisms | **Verified fixed** | Queue `$tries` is the single authority; `failed()` marks `TimedOut`; no internal attempt cap remains. | None |
| 2.7 Job timeout equals HTTP timeout | **Still valid (claim of fixed is false)** | `ApplyWifiConfiguration` and `MonitorGenieAcsTask` use `task_timeout_seconds` (60); `GenieAcsApiClient` uses `http_timeout_seconds` (60). | Task 1 |
| 2.8 Router selection inconsistent | **Verified fixed** | Dashboard and Wi-Fi settings both use `Router::forUser($user)->latestFirst()->first()`; `RouterSeeder` creates one router. | None |
| 2.9 `RouterInformationService` conflates read failure with offline | **Valid** | `catch (Throwable)` sets `Offline` even when `getDevice()` succeeded; it also writes during a GET and swallows DB exceptions. | Task 14 |
| 2.10 Login lowercasing vs. case-sensitive lookup | **Valid** | `LoginRequest` lowercases `identity`; `AuthController` uses exact `where('username', $identity)` and an extra `exists()` query. | Task 4 |
| 2.11 `request_id` always null in job logs | **Valid** | Jobs read `request()->headers->get('X-Request-ID')` in a queue worker where no HTTP request exists. | Task 3 |
| 2.12 GenieACS API client shapes don't match real NBI | **Valid** | Client uses `/devices/{id}`, `/devices/{id}/parameters`, `/tasks/{id}`; `parameterValues` uses `{name, value}` objects; `getWifiSettings()` expects flat `ssid`; `deviceIsOnline()` looks for `online`/`connected`/`reachable`. | Tasks 9–13 |
| 2.13 Roadmap/implementation mismatch | **Valid** | Phase 4 says Livewire toggle (implementation is Alpine); Phase 6 table says `Pending/Failed → Failed` (code allows `Pending`/`Processing`); Phase 11 says Planned. | Task 24 |

### Section 3 — Dead / redundant code

All listed items were checked and are genuinely fixed except:

| Issue | Verdict | Evidence | Action |
|---|---|---|---|
| `RouterParameterMapping::data_model` removed from fillable/model metadata | **Stale / invalid** | `data_model` is still in `#[Fillable]`, PHPDoc, factory, seeder, admin form, validation, and tests. It is actively used by the admin mapping UI. | Keep it; correct `docs/issues.md` in Task 24 |
| `routes/console.php` no longer only has `inspire` | **Stale wording** | `routes/console.php` still only has `inspire`; the sweeper is scheduled in `bootstrap/app.php`. The requirement is satisfied. | Correct `docs/issues.md` in Task 24 |

Verified fixed: unused `WifiController::store()` assignment, unused eager loads, empty `⚡password-toggle.blade.php`, dead poller markup, unused `request-summary` import, inert `wire:key`, duplicate offline warning, `User::initials()`, `User::active()` scope, retained `forUser()` scopes, `GenieAcsService::getWifiSettings()` return keys, retained `retryTask()`, removed mock helpers, removed `active` middleware alias, removed guest branch in `EnsureActiveAccount`, removed shadowed PWA routes, removed `welcome.blade.php`, deleted starter tests, `SAFE_COLUMNS` reuse, env-configurable retry intervals, renamed timeout config keys, and removed `Password::defaults()`.

### Section 4 — Security / robustness

| Issue | Verdict | Evidence | Action |
|---|---|---|---|
| 4.1 Password replay fields hidden | **Verified fixed** | `#[Hidden]` and not in `#[Fillable]`; test covers it. | None |
| 4.2 `DatabaseSeeder` creates known credentials | **Valid** | `DatabaseSeeder` always creates `test@example.com` / `password`. | Task 6 |
| 4.3 Synchronous GenieACS calls on page render | **Valid** | `DashboardController`, `RouterController`, and `WifiController::create` call `RouterInformationService::currentWifiSsid()` synchronously, which makes blocking NBI calls. | Task 14 |
| 4.4 `ShouldBeUnique` without `uniqueFor` | **Valid** | Both jobs implement `ShouldBeUnique` but define no `uniqueFor`. | Task 1 |
| 4.5 Mock state survives queue processes | **Verified fixed** | `MockGenieAcsClient` persists task/device state in the cache. | None |
| 4.6 Manifest marks same PNG `any maskable` | **Valid** | `public/manifest.json` uses `"purpose": "any maskable"` for both PNGs. | Task 7 |
| 4.7 `composer.json` PHP constraint mismatch | **Valid** | `composer.json` says `^8.3`; `AGENTS.md` says PHP 8.5; local CLI is PHP 8.5.13. | Task 8 |

### Additional findings (not in `docs/issues.md`)

- `docs/manual.md` §2.8 still describes the account page as a placeholder.
- `docs/manual.md` §2.2 claims case-insensitive login; this becomes true only after Task 4.
- `docs/manual.md` §2.6 does not mention the pending router-availability message.
- `docs/manual.md` §4.4 promises a `request_id` in every exception context; jobs currently log `null`.
- `docs/manual.md` §4.5 describes manual backups only.
- `docs/manual.md` route map lists `/pwa/install` (`pwa.install`), but no such route exists; `docs/roadmap.md` Phase 8 also references it. SRS §4.1 lists an Installation Guide page. Task 23 restores a simple authenticated installation guide page.
- `docs/roadmap.md` Phase 11 status is stale; Phase 4 step 3 says Livewire; Phase 6 transition table disagrees with `WifiConfigurationService::markFailed()`.

## Architecture Decisions

- **Treat `docs/issues.md` as an audit input, not ground truth.** Update it with verified statuses after the fixes so future audits do not re-open stale claims.
- **Keep the existing stack and patterns.** Pest feature/unit tests, Form Requests, service classes, queued jobs, Blade + Tailwind + Alpine, Laravel 13 attributes (`#[Fillable]`, `#[Hidden]`, `#[Scope]`), and the existing mock/API GenieACS contract. No new dependencies.
- **The mock driver remains the default.** Development, CI, and every task in this plan run with `GENIEACS_DRIVER=mock`; no real GenieACS connection details are required. Tasks 9–13 align the API client and are verified with HTTP fakes and unit tests. Real-ACS verification remains Phase 10 and is blocked on the client's GenieACS version, NBI URL/credentials, and a physical test router.
- **GenieACS NBI alignment is isolated behind the existing contract.** Add `getDevices()`, use query-string endpoints for devices/tasks, send `parameterValues` triples, normalize nested parameter trees, and derive online status from `_lastInform`. Keep the mock driver fully functional.
- **Page renders must not call GenieACS.** `RouterInformationService` will read a short-lived cache and dispatch a unique `RefreshRouterInformation` job; the job performs the NBI calls and updates router status. This addresses both NFR-WEB-001 and the "write during GET" concern.
- **Router-specific validation lives on `RouterParameterMapping`.** Add min/max/pattern columns with defaults matching current behavior (SSID 1–32, password 8–63), expose them in the admin mapping form, and apply them in `ChangeWifiRequest`.
- **Backups are a small Artisan command, not a new dependency.** Copy the SQLite database to `storage/app/backups`, prune old backups, schedule daily, and document restore.
- **Manual PWA testing is a documented checklist**, not an automated test.

## Task List

### Phase 1: Correctness, security, and configuration

#### Task 1: Separate job timeout from HTTP timeout and add `uniqueFor`

**Description:** Add a `job_timeout_seconds` config value that exceeds `http_timeout_seconds` (default 70 vs. 60) and use it for both jobs. Add a `uniqueFor()` method (or `#[UniqueFor]` attribute) to both jobs, configurable via `genieacs.unique_for_seconds` (default 300), so uniqueness does not depend on an unbounded cache lock.

**Acceptance criteria:**
- [x] `ApplyWifiConfiguration::$timeout` and `MonitorGenieAcsTask::$timeout` use `genieacs.job_timeout_seconds`, which is greater than `genieacs.http_timeout_seconds` by default.
- [x] Both jobs expose a finite uniqueness window (default 300 seconds).
- [x] Tests assert the configured timeout relationship and uniqueness window.

**Verification:**
- [x] `php artisan test --compact tests/Feature/Jobs`
- [x] `vendor/bin/pint --dirty --format agent`
- [x] `vendor/bin/phpstan analyse --memory-limit=1G`

**Dependencies:** None

**Files likely touched:**
- `config/genieacs.php`
- `.env.example`
- `app/Jobs/ApplyWifiConfiguration.php`
- `app/Jobs/MonitorGenieAcsTask.php`
- `tests/Feature/Jobs/ApplyWifiConfigurationTest.php`
- `tests/Feature/Jobs/MonitorGenieAcsTaskTest.php`

**Estimated scope:** Medium (5–6 files)

#### Task 2: Fix monitor deadline boundary

**Description:** In `MonitorGenieAcsTask::handle()`, poll the task before applying the deadline check. If the task is `done`/`failed`/`timed_out`, handle that result even at the deadline; only mark `TimedOut` when the task is still pending and the deadline has been reached. This makes the final retry useful instead of always timing out before polling.

**Acceptance criteria:**
- [x] A task that reports `done` at the deadline is verified and marked `Successful`.
- [x] A pending task at the deadline is marked `TimedOut` without releasing again.
- [x] Existing timeout/retry tests still pass.

**Verification:**
- [x] `php artisan test --compact tests/Feature/Jobs/MonitorGenieAcsTaskTest.php`
- [x] `vendor/bin/pint --dirty --format agent`

**Dependencies:** Task 1 (same job file)

**Files likely touched:**
- `app/Jobs/MonitorGenieAcsTask.php`
- `tests/Feature/Jobs/MonitorGenieAcsTaskTest.php`

**Estimated scope:** Small (2 files)

#### Task 3: Include a non-null `request_id` in job logs

**Description:** Give both jobs a `requestId` property captured at dispatch time from `X-Request-ID` or a generated UUID. Pass the same ID from `ApplyWifiConfiguration` to `MonitorGenieAcsTask`, use it in all failure logs, and include it in the administrator retry failure log.

**Acceptance criteria:**
- [x] Job failure logs contain a non-empty `request_id`.
- [x] `ApplyWifiConfiguration` passes its request ID to the monitor job.
- [x] Administrator retry failure logs include a `request_id`.
- [x] Existing log-redaction tests still pass.

**Verification:**
- [x] `php artisan test --compact tests/Feature/Jobs tests/Feature/Admin/AdminRequestRetryTest.php`
- [x] `vendor/bin/pint --dirty --format agent`

**Dependencies:** Task 1 (same job files)

**Files likely touched:**
- `app/Jobs/ApplyWifiConfiguration.php`
- `app/Jobs/MonitorGenieAcsTask.php`
- `app/Http/Controllers/Admin/WifiRequestController.php`
- `tests/Feature/Jobs/ApplyWifiConfigurationTest.php`
- `tests/Feature/Jobs/MonitorGenieAcsTaskTest.php`
- `tests/Feature/Admin/AdminRequestRetryTest.php`

**Estimated scope:** Medium (5–6 files)

#### Task 4: Make login identity lookup case-insensitive

**Description:** Replace the exact `where('username', $identity)` lookup and extra `exists()` query with a case-insensitive username lookup, then a case-insensitive email fallback. Verify the password with `Hash::check()`, preserve the generic failure message and eligibility checks, and log the user in with `Auth::login()`.

**Acceptance criteria:**
- [x] A username stored with uppercase characters can authenticate with any case.
- [x] An email stored with uppercase characters can authenticate with any case.
- [x] Username still takes precedence over another user's email.
- [x] Unknown accounts, wrong passwords, and ineligible accounts still return the generic error.
- [x] Login throttling still works.

**Verification:**
- [x] `php artisan test --compact tests/Feature/Auth/AuthenticationTest.php`
- [x] `vendor/bin/pint --dirty --format agent`

**Dependencies:** None

**Files likely touched:**
- `app/Http/Controllers/AuthController.php`
- `app/Http/Requests/LoginRequest.php`
- `tests/Feature/Auth/AuthenticationTest.php`

**Estimated scope:** Small (3 files)

#### Task 5: Add route-level rate limiting to `POST /wifi/settings`

**Description:** Define a `wifi-settings` rate limiter in `AppServiceProvider` (for example, 10 requests per minute per authenticated user + IP) and apply `throttle:wifi-settings` to the Wi-Fi settings submission route.

**Acceptance criteria:**
- [x] The submission route uses the named limiter.
- [x] Exceeding the limit returns HTTP 429.
- [x] Existing validation and business-rule tests still pass.

**Verification:**
- [x] `php artisan test --compact tests/Feature/WifiSettingsTest.php`
- [x] `vendor/bin/pint --dirty --format agent`

**Dependencies:** None

**Files likely touched:**
- `app/Providers/AppServiceProvider.php`
- `routes/web.php`
- `tests/Feature/WifiSettingsTest.php`

**Estimated scope:** Small (3 files)

#### Task 6: Prevent demo seeding in production

**Description:** Make `DatabaseSeeder` refuse to run when `app()->isProduction()` and print a warning instead of creating the known `test@example.com` / `password` account. Update the manual's demo-data section.

**Acceptance criteria:**
- [x] Running `DatabaseSeeder` in production creates no users, routers, mappings, or requests.
- [x] Local/testing seeding behavior is unchanged.
- [x] `docs/manual.md` §4.9 documents the production guard.

**Verification:**
- [x] `php artisan test --compact tests/Feature/Database/DemoSeederTest.php`
- [x] `vendor/bin/pint --dirty --format agent`

**Dependencies:** None

**Files likely touched:**
- `database/seeders/DatabaseSeeder.php`
- `tests/Feature/Database/DemoSeederTest.php`
- `docs/manual.md`

**Estimated scope:** Small (3 files)

#### Task 7: Provide properly padded maskable PWA icons

**Description:** Generate `icon-192-maskable.png` and `icon-512-maskable.png` with safe-zone padding (using ImageMagick, which is available), keep the existing icons as `"purpose": "any"`, and add separate `"purpose": "maskable"` manifest entries. Extend the PWA shell test to verify the maskable assets and purposes.

**Acceptance criteria:**
- [x] Manifest has separate `any` and `maskable` icon entries.
- [x] Maskable PNGs exist with the expected dimensions and safe-zone padding.
- [x] `PwaShellTest` covers the new entries.

**Verification:**
- [x] `php artisan test --compact tests/Feature/PwaShellTest.php`
- [x] `npm run build` (if any asset references change)

**Dependencies:** None

**Files likely touched:**
- `public/manifest.json`
- `public/icons/icon-192-maskable.png`
- `public/icons/icon-512-maskable.png`
- `tests/Feature/PwaShellTest.php`

**Estimated scope:** Small (4 files)

#### Task 8: Align `composer.json` PHP constraint with the project runtime

**Description:** Update `"php": "^8.3"` to `"^8.5"` to match `AGENTS.md` and the installed PHP 8.5.13 runtime, and refresh the lock file metadata if needed.

**Acceptance criteria:**
- [x] `composer.json` requires PHP `^8.5`.
- [x] `composer validate` reports no lock-file mismatch (or the lock file is refreshed with `composer update --lock --no-install`).

**Verification:**
- [x] `composer validate --no-check-publish`
- [x] `composer update --lock --no-install` (if network access is available)

**Dependencies:** None

**Files likely touched:**
- `composer.json`
- `composer.lock` (metadata only, if refreshed)

**Estimated scope:** Extra small (1–2 files)

### Checkpoint: Phase 1

- [x] All Phase 1 tests pass.
- [x] `vendor/bin/pint --dirty --format agent` passes.
- [x] `vendor/bin/phpstan analyse --memory-limit=1G` passes.
- [x] `npm run build` succeeds after the manifest/icon change.
- [ ] Review with human before proceeding to GenieACS changes.

### Phase 2: GenieACS NBI alignment

#### Task 9: Add the NBI "Retrieve devices" operation

**Description:** Add `getDevices(): array` to `GenieAcsClient`, implement it in `GenieAcsApiClient` (`GET /devices/`), `MockGenieAcsClient`, and `GenieAcsService`, and cover it with unit tests.

**Acceptance criteria:**
- [x] The contract exposes a device-list operation.
- [x] The API client calls the NBI device-list endpoint.
- [x] The mock returns a deterministic device list.
- [x] Unit tests cover the new operation.

**Verification:**
- [x] `php artisan test --compact tests/Unit/Services/GenieACS`
- [x] `vendor/bin/pint --dirty --format agent`

**Dependencies:** None

**Files likely touched:**
- `app/Services/GenieACS/Contracts/GenieAcsClient.php`
- `app/Services/GenieACS/GenieAcsApiClient.php`
- `app/Services/GenieACS/MockGenieAcsClient.php`
- `app/Services/GenieACS/GenieAcsService.php`
- `tests/Unit/Services/GenieACS/GenieAcsApiClientTest.php`
- `tests/Unit/Services/GenieACS/MockGenieAcsClientTest.php`

**Estimated scope:** Medium (5–6 files)

#### Task 10: Align API client endpoints and task payload with real NBI

**Description:** Change `GenieAcsApiClient` to use query-string endpoints for devices and tasks (`/devices/?query=...`, `/tasks/?query=...`), send `setParameterValues` as `[name, value, type]` triples, and verify the retry endpoint against the documented NBI for the installed GenieACS version. Update HTTP-fake tests.

**Acceptance criteria:**
- [x] Device and task lookups use the NBI query-string endpoints.
- [x] `changeWifiSettings()` sends `parameterValues` triples with `xsd:string` types.
- [x] Retry uses the documented NBI endpoint.
- [x] HTTP-fake tests assert URLs, query parameters, and payload shape.

**Verification:**
- [x] `php artisan test --compact tests/Unit/Services/GenieACS/GenieAcsApiClientTest.php`
- [x] `vendor/bin/pint --dirty --format agent`

**Dependencies:** Task 9 (same client/contract)

**Files likely touched:**
- `app/Services/GenieACS/GenieAcsApiClient.php`
- `tests/Unit/Services/GenieACS/GenieAcsApiClientTest.php`

**Estimated scope:** Small (2 files)

#### Task 11: Normalize real NBI device payloads and online status

**Description:** Update `GenieAcsService` to read the serial number from `_deviceId._SerialNumber`, derive online status from `_lastInform` using a configurable threshold (`genieacs.online_threshold_seconds`, default 300), and extract nested parameter values from the device tree (for example `Device.WiFi.SSID.1.SSID._value`). Keep legacy flat-key fallbacks for mock/unit payloads.

**Acceptance criteria:**
- [x] Nested device payloads normalize to the existing `deviceId`, `serialNumber`, and `online` shape.
- [x] `_lastInform` within the threshold reports online; older or missing reports unknown/offline as documented.
- [x] Nested parameter extraction works for TR-098 and TR-181 paths.
- [x] Unit tests cover nested payloads, serial extraction, and `_lastInform` thresholds.

**Verification:**
- [x] `php artisan test --compact tests/Unit/Services/GenieACS/GenieAcsServiceTest.php`
- [x] `vendor/bin/pint --dirty --format agent`

**Dependencies:** Task 10

**Files likely touched:**
- `app/Services/GenieACS/GenieAcsService.php`
- `config/genieacs.php`
- `tests/Unit/Services/GenieACS/GenieAcsServiceTest.php`

**Estimated scope:** Medium (3 files)

#### Task 12: Thread the SSID parameter path through the GenieACS contract

**Description:** Add the SSID parameter path argument to `getWifiSettings()` in the contract, API client, mock client, and service so real NBI reads the mapped parameter instead of a flat `ssid` key. Update unit tests and mock behavior.

**Acceptance criteria:**
- [x] `getWifiSettings()` accepts the SSID parameter path.
- [x] The API client extracts the value for that path from the device payload.
- [x] The mock returns the stored SSID regardless of path.
- [x] Unit tests cover the new signature and extraction.

**Verification:**
- [x] `php artisan test --compact tests/Unit/Services/GenieACS`
- [x] `vendor/bin/pint --dirty --format agent`

**Dependencies:** Tasks 10–11

**Files likely touched:**
- `app/Services/GenieACS/Contracts/GenieAcsClient.php`
- `app/Services/GenieACS/GenieAcsApiClient.php`
- `app/Services/GenieACS/MockGenieAcsClient.php`
- `app/Services/GenieACS/GenieAcsService.php`
- `tests/Unit/Services/GenieACS/GenieAcsApiClientTest.php`
- `tests/Unit/Services/GenieACS/GenieAcsServiceTest.php`
- `tests/Unit/Services/GenieACS/MockGenieAcsClientTest.php`

**Estimated scope:** Medium (5–7 files)

#### Task 13: Resolve mappings and pass the SSID path from callers

**Description:** Update `RouterInformationService` and `MonitorGenieAcsTask` to resolve the router's enabled `RouterParameterMapping` via `RouterService` and pass `ssid_parameter` to `getWifiSettings()`. If no mapping exists, return the unavailable message or fail verification safely.

**Acceptance criteria:**
- [x] Both callers resolve the mapping and pass the SSID parameter path.
- [x] Missing/disabled mappings produce a customer-safe unavailable/failed result.
- [x] Feature tests cover the mapping path and missing-mapping case.

**Verification:**
- [x] `php artisan test --compact tests/Feature/DashboardTest.php tests/Feature/Jobs/MonitorGenieAcsTaskTest.php`
- [x] `vendor/bin/pint --dirty --format agent`

**Dependencies:** Task 12

**Files likely touched:**
- `app/Services/RouterInformationService.php`
- `app/Jobs/MonitorGenieAcsTask.php`
- `tests/Feature/DashboardTest.php`
- `tests/Feature/Jobs/MonitorGenieAcsTaskTest.php`

**Estimated scope:** Medium (4 files)

### Checkpoint: Phase 2

- [x] GenieACS unit tests pass.
- [x] Mock driver feature tests pass.
- [x] `vendor/bin/pint --dirty --format agent` passes.
- [x] `vendor/bin/phpstan analyse --memory-limit=1G` passes.
- [ ] Review the NBI endpoint/payload assumptions against the client's GenieACS version before Phase 10 integration.

### Phase 3: Router information refresh and SRS gaps

#### Task 14: Move router information refresh to a queued job and isolate failures

**Description:** Add a unique `RefreshRouterInformation` job that performs the GenieACS device/settings reads, updates router status, and caches the result. `RouterInformationService::currentWifiSsid()` should return fresh cached data, dispatch the job for stale/missing data, and never call GenieACS during a page render. Only mark a router `Offline` when the device reports offline; a settings-read failure must not change an online status, and unexpected DB errors must not be swallowed by a blanket `catch (Throwable)`.

**Acceptance criteria:**
- [x] Dashboard, router details, and Wi-Fi settings pages do not make synchronous NBI calls.
- [x] A device lookup failure leaves status `Unknown` (or unchanged), not `Offline`.
- [x] A settings-read failure leaves the status determined by the device lookup.
- [x] The refresh job is unique per router and updates the cache/status.
- [x] Tests cover fresh cache, stale cache, sync-queue refresh, and failure isolation.

**Verification:**
- [x] `php artisan test --compact tests/Feature/DashboardTest.php tests/Feature/RouterTest.php tests/Feature/WifiSettingsTest.php`
- [x] `vendor/bin/pint --dirty --format agent`
- [x] `vendor/bin/phpstan analyse --memory-limit=1G`

**Dependencies:** Tasks 11–13

**Files likely touched:**
- `app/Jobs/RefreshRouterInformation.php` (new)
- `app/Services/RouterInformationService.php`
- `tests/Feature/DashboardTest.php`
- `tests/Feature/RouterTest.php`
- `tests/Feature/WifiSettingsTest.php`

**Estimated scope:** Medium (5 files)

#### Task 15: Display the router MAC address

**Description:** Add a MAC address row to `resources/views/components/router-details.blade.php`, using the existing `mac_address` field and an em dash when null. Update feature tests and the manual's router details section.

**Acceptance criteria:**
- [x] Router details show the MAC address when present and `—` when absent.
- [x] Dashboard and router-details tests assert the MAC address.
- [x] `docs/manual.md` §2.3/§2.4 lists the MAC address.

**Verification:**
- [x] `php artisan test --compact tests/Feature/RouterTest.php tests/Feature/DashboardTest.php`
- [x] `npm run build`

**Dependencies:** None

**Files likely touched:**
- `resources/views/components/router-details.blade.php`
- `tests/Feature/RouterTest.php`
- `tests/Feature/DashboardTest.php`
- `docs/manual.md`

**Estimated scope:** Small (4 files)

#### Task 16: Explain pending requests waiting for the router

**Description:** Update the pending status copy so customers are told the request is waiting for the router to become available. Prefer changing `WifiRequestStatus::customerDescription()` for `Pending` and/or the status details partial, and add a test.

**Acceptance criteria:**
- [x] Pending requests display a router-availability explanation.
- [x] Processing/success/failure copy is unchanged.
- [x] `RequestStatusTest` asserts the new message.
- [x] `docs/manual.md` §2.6 reflects the message.

**Verification:**
- [x] `php artisan test --compact tests/Feature/RequestStatusTest.php`
- [x] `npm run build`

**Dependencies:** None

**Files likely touched:**
- `app/Enums/WifiRequestStatus.php`
- `resources/views/wifi/partials/request-status-details.blade.php` (if needed)
- `tests/Feature/RequestStatusTest.php`
- `docs/manual.md`

**Estimated scope:** Small (3–4 files)

#### Task 17: Verify and test the account page

**Description:** The account page is no longer a placeholder; add a feature test proving it shows the customer's name and customer number and does not contain placeholder text. Optionally show email/username if useful, but keep the page read-only. Update `docs/manual.md` §2.8.

**Acceptance criteria:**
- [x] A feature test covers the account page content and ownership.
- [x] `docs/manual.md` §2.8 describes the actual page.
- [x] No placeholder copy remains in the view or manual.

**Verification:**
- [x] `php artisan test --compact tests/Feature/AccountTest.php` (new)
- [x] `npm run build`

**Dependencies:** None

**Files likely touched:**
- `resources/views/account/show.blade.php` (only if adding fields)
- `tests/Feature/AccountTest.php` (new)
- `docs/manual.md`

**Estimated scope:** Small (3 files)

#### Task 18: Add router-specific validation restriction columns

**Description:** Add a migration and model/factory/seeder support for per-mapping restrictions: `ssid_min_length` (default 1), `ssid_max_length` (default 32), `ssid_pattern` (nullable), `password_min_length` (default 8), `password_max_length` (default 63), and `password_pattern` (nullable). Keep `data_model` unchanged because it is actively used by the admin mapping UI.

**Acceptance criteria:**
- [x] Migration adds the columns with defaults matching current behavior.
- [x] Model fillable/PHPDoc/casts include the new fields.
- [x] Factory and seeder provide valid defaults.
- [x] Model tests cover the new attributes.

**Verification:**
- [x] `php artisan test --compact tests/Feature/Models/RouterParameterMappingTest.php`
- [x] `vendor/bin/pint --dirty --format agent`

**Dependencies:** None

**Files likely touched:**
- `database/migrations/2026_12_16_000000_add_validation_restrictions_to_router_parameter_mappings_table.php` (new)
- `app/Models/RouterParameterMapping.php`
- `database/factories/RouterParameterMappingFactory.php`
- `database/seeders/RouterParameterMappingSeeder.php`
- `tests/Feature/Models/RouterParameterMappingTest.php`

**Estimated scope:** Medium (5 files)

#### Task 19: Expose mapping restrictions in the admin mapping UI

**Description:** Add form fields, validation, and audit logging for the new restriction columns in the admin parameter-mapping create/edit flow. Validate min/max ranges and reject invalid regex patterns.

**Acceptance criteria:**
- [x] Admin create/edit forms render and save the restriction fields.
- [x] Validation rejects out-of-range lengths and invalid regex patterns.
- [x] Audit log records changes to the new fields.
- [x] Existing mapping tests still pass.

**Verification:**
- [x] `php artisan test --compact tests/Feature/Admin/AdminMappingFormTest.php tests/Feature/Admin/AdminMappingIndexTest.php`
- [x] `vendor/bin/pint --dirty --format agent`

**Dependencies:** Task 18

**Files likely touched:**
- `app/Http/Requests/Admin/StoreRouterParameterMappingRequest.php`
- `app/Http/Requests/Admin/UpdateRouterParameterMappingRequest.php`
- `app/Http/Controllers/Admin/RouterParameterMappingController.php`
- `resources/views/admin/parameter-mappings/form.blade.php`
- `tests/Feature/Admin/AdminMappingFormTest.php`

**Estimated scope:** Medium (5 files)

#### Task 20: Apply mapping restrictions in `ChangeWifiRequest`

**Description:** Resolve the router's enabled mapping in `ChangeWifiRequest` and apply its SSID/password min/max lengths and optional patterns in addition to the base rules. Add an explicit `min:1` for SSID. Keep the existing ownership, mapping, rate-limit, duplicate, and idempotency checks.

**Acceptance criteria:**
- [x] A mapping with a higher SSID minimum rejects shorter SSIDs.
- [x] A mapping with a lower SSID maximum rejects longer SSIDs.
- [x] Password min/max and optional patterns are enforced.
- [x] Default mappings preserve current behavior.
- [x] Existing Wi-Fi settings tests still pass.

**Verification:**
- [x] `php artisan test --compact tests/Feature/WifiSettingsTest.php`
- [x] `vendor/bin/pint --dirty --format agent`

**Dependencies:** Tasks 18–19

**Files likely touched:**
- `app/Http/Requests/ChangeWifiRequest.php`
- `tests/Feature/WifiSettingsTest.php`

**Estimated scope:** Medium (2 files)

#### Task 21: Implement a database backup command and schedule

**Description:** Add an Artisan command that copies the SQLite database to `storage/app/backups` with a timestamped filename, prunes backups older than a configurable retention (default 7 days), and logs the result. Schedule it daily in `bootstrap/app.php`. Document backup and restore in `docs/manual.md` §4.5.

**Acceptance criteria:**
- [x] The command creates a timestamped backup of the configured SQLite database.
- [x] Old backups are pruned according to the retention option.
- [x] Non-file database connections fail with a clear message instead of corrupting data.
- [x] The command is scheduled daily.
- [x] A feature test covers backup creation and pruning using a temporary SQLite file.

**Verification:**
- [x] `php artisan test --compact tests/Feature/BackupDatabaseTest.php` (new)
- [x] `vendor/bin/pint --dirty --format agent`

**Dependencies:** None

**Files likely touched:**
- `app/Console/Commands/BackupDatabase.php` (new)
- `bootstrap/app.php`
- `tests/Feature/BackupDatabaseTest.php` (new)
- `docs/manual.md`

**Estimated scope:** Medium (4 files)

#### Task 22: Add a manual PWA device-testing checklist

**Description:** Add a concrete manual verification checklist for Chrome Android, Safari iOS, and desktop browsers covering install, standalone mode, service worker registration, offline page, update prompt, responsive layout, and session persistence. Record results in the roadmap acceptance section.

**Acceptance criteria:**
- [x] `docs/manual.md` contains the checklist.
- [x] `docs/roadmap.md` references the checklist in Phase 12/final acceptance.
- [x] The checklist distinguishes automated coverage from manual device checks.

**Verification:**
- [ ] Manual review of the checklist against SRS §9.3.
- [x] No code changes required.

**Dependencies:** None

**Files likely touched:**
- `docs/manual.md`
- `docs/roadmap.md`

**Estimated scope:** Extra small (2 files)

#### Task 23: Restore the PWA installation guide page

**Description:** `docs/manual.md` and `docs/roadmap.md` reference `/pwa/install` (`pwa.install`), and SRS §4.1 lists an Installation Guide page, but no route exists. Add a simple authenticated page with platform-specific install instructions and link it from the account page or dashboard.

**Acceptance criteria:**
- [x] `GET /pwa/install` is available to active customers and redirects guests to login.
- [x] The page explains installation on Android, iOS, and desktop.
- [x] The route name `pwa.install` exists and is covered by a test.
- [x] The manual route map and roadmap Phase 8 are accurate.

**Verification:**
- [x] `php artisan test --compact tests/Feature/PwaInstallGuideTest.php` (new)
- [x] `npm run build`

**Dependencies:** None

**Files likely touched:**
- `routes/web.php`
- `resources/views/pwa/install.blade.php` (new)
- `tests/Feature/PwaInstallGuideTest.php` (new)
- `docs/manual.md`
- `docs/roadmap.md`

**Estimated scope:** Small (5 files)

### Checkpoint: Phase 3

- [x] All Phase 3 tests pass.
- [x] `vendor/bin/pint --dirty --format agent` passes.
- [x] `vendor/bin/phpstan analyse --memory-limit=1G` passes.
- [x] `npm run build` succeeds.
- [ ] Manual review of the new admin mapping fields and backup command.

### Phase 4: Documentation reconciliation

#### Task 24: Reconcile `docs/roadmap.md`, `docs/manual.md`, and `docs/issues.md`

**Description:** Update the documentation to match the verified implementation and the changes from this plan:
- `docs/roadmap.md`: Phase 4 step 3 Alpine instead of Livewire; Phase 6 transition table `Pending/Processing → Failed`; Phase 11 status Complete with a completion note; Phase 8 `/pwa/install` accurate; Phase 12 backup command reference.
- `docs/manual.md`: §2.2 case-insensitive login; §2.3/§2.4 MAC address; §2.5 SSID/password rules and per-router restrictions; §2.6 pending router-availability message; §2.8 account page; §4.4 request IDs in job logs; §4.5 backup command; §4.9 production seeder guard; route map `/pwa/install`.
- `docs/issues.md`: mark verified-fixed items accurately; correct stale claims (`data_model` still used, `routes/console.php` schedule location, account page not a placeholder, SSID min not a defect); record residual fixes (job timeout, monitor deadline, NBI shapes) as resolved.

**Acceptance criteria:**
- [x] No documentation contradicts the code.
- [x] Every issue in `docs/issues.md` has an accurate status and a reference to the task that resolved it.
- [x] The manual route map matches `php artisan route:list --except-vendor`.

**Verification:**
- [x] `php artisan route:list --except-vendor`
- [x] Manual diff review of `docs/roadmap.md`, `docs/manual.md`, and `docs/issues.md`.

**Dependencies:** Tasks 1–23

**Files likely touched:**
- `docs/roadmap.md`
- `docs/manual.md`
- `docs/issues.md`

**Estimated scope:** Medium (3 files)

### Checkpoint: Complete

- [x] All acceptance criteria met.
- [x] `php artisan test --compact` passes.
- [x] `vendor/bin/pint --dirty --format agent` passes.
- [x] `vendor/bin/phpstan analyse --memory-limit=1G` passes.
- [x] `npm run build` succeeds.
- [x] `php artisan route:list --except-vendor` matches the manual route map.
- [ ] Ready for review.

## Risks and Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Real GenieACS NBI endpoint/payload assumptions differ from the client's installed version | High | Keep the mock driver passing; isolate endpoint/payload changes in `GenieAcsApiClient`; verify against the client's GenieACS version in Phase 10 before production. |
| Moving router info to a queued job changes first-load behavior | Medium | Return cached stale data when available and a clear "checking" message when empty; tests cover sync-queue and async behavior. |
| Per-router validation migration changes existing mappings | Medium | Defaults preserve current behavior (SSID 1–32, password 8–63); add tests for default and custom mappings. |
| Backup command only supports SQLite | Medium | Fail clearly for non-file connections; document the SQLite scope and restore procedure. |
| `composer.lock` metadata refresh needs network access | Low | Run `composer validate`; if network is unavailable, update `composer.json` and note the lock refresh as a follow-up. |
| Documentation drift recurs | Medium | Task 24 updates all three docs and verifies the route map against `route:list`. |

## Open Questions

- Real GenieACS connection details and a physical test router are not available yet. Should the NBI endpoint/payload assumptions be confirmed against the client's installed GenieACS version before or during Phase 10?
- Should the per-router SSID minimum default to 1 (current behavior) or a stricter value such as 3? The plan assumes 1 to preserve existing behavior and IEEE 802.11 compatibility.
- Should the account page also display email and username, or remain limited to name and customer number? The plan treats this as optional.
- For the backup command, is SQLite-only support sufficient for the target deployment, or is a MySQL/PostgreSQL dump path required?
- Should the PWA installation guide page be linked from the dashboard, the account page, or both?
