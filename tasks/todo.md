# Task List: Verify and Resolve `docs/issues.md`

Plan: `tasks/plan.md`

## Phase 1: Correctness, security, and configuration

- [x] Task 1: Separate job timeout from HTTP timeout and add `uniqueFor`
- [x] Task 2: Fix monitor deadline boundary
- [x] Task 3: Include a non-null `request_id` in job logs
- [x] Task 4: Make login identity lookup case-insensitive
- [x] Task 5: Add route-level rate limiting to `POST /wifi/settings`
- [x] Task 6: Prevent demo seeding in production
- [x] Task 7: Provide properly padded maskable PWA icons
- [x] Task 8: Align `composer.json` PHP constraint with the project runtime

### Checkpoint: Phase 1

- [x] All Phase 1 tests pass
- [x] `vendor/bin/pint --dirty --format agent` passes
- [x] `vendor/bin/phpstan analyse --memory-limit=1G` passes
- [x] `npm run build` succeeds
- [ ] Review with human before proceeding

## Phase 2: GenieACS NBI alignment

- [x] Task 9: Add the NBI "Retrieve devices" operation
- [x] Task 10: Align API client endpoints and task payload with real NBI
- [x] Task 11: Normalize real NBI device payloads and online status
- [x] Task 12: Thread the SSID parameter path through the GenieACS contract
- [x] Task 13: Resolve mappings and pass the SSID path from callers

### Checkpoint: Phase 2

- [x] GenieACS unit tests pass
- [x] Mock driver feature tests pass
- [x] `vendor/bin/pint --dirty --format agent` passes
- [x] `vendor/bin/phpstan analyse --memory-limit=1G` passes
- [ ] Review NBI assumptions against the client's GenieACS version

## Phase 3: Router information refresh and SRS gaps

- [x] Task 14: Move router information refresh to a queued job and isolate failures
- [x] Task 15: Display the router MAC address
- [x] Task 16: Explain pending requests waiting for the router
- [x] Task 17: Verify and test the account page
- [x] Task 18: Add router-specific validation restriction columns
- [x] Task 19: Expose mapping restrictions in the admin mapping UI
- [x] Task 20: Apply mapping restrictions in `ChangeWifiRequest`
- [x] Task 21: Implement a database backup command and schedule
- [x] Task 22: Add a manual PWA device-testing checklist
- [x] Task 23: Restore the PWA installation guide page

### Checkpoint: Phase 3

- [x] All Phase 3 tests pass
- [x] `vendor/bin/pint --dirty --format agent` passes
- [x] `vendor/bin/phpstan analyse --memory-limit=1G` passes
- [x] `npm run build` succeeds
- [ ] Manual review of admin mapping fields and backup command

## Phase 4: Documentation reconciliation

- [x] Task 24: Reconcile `docs/roadmap.md`, `docs/manual.md`, and `docs/issues.md`

### Checkpoint: Complete

- [x] All acceptance criteria met
- [x] `php artisan test --compact` passes
- [x] `vendor/bin/pint --dirty --format agent` passes
- [x] `vendor/bin/phpstan analyse --memory-limit=1G` passes
- [x] `npm run build` succeeds
- [x] `php artisan route:list --except-vendor` matches the manual route map
- [ ] Ready for review
