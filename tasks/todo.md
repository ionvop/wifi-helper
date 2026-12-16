# Task List: Verify and Resolve `docs/issues.md`

Plan: `tasks/plan.md`

## Phase 1: Correctness, security, and configuration

- [ ] Task 1: Separate job timeout from HTTP timeout and add `uniqueFor`
- [ ] Task 2: Fix monitor deadline boundary
- [ ] Task 3: Include a non-null `request_id` in job logs
- [ ] Task 4: Make login identity lookup case-insensitive
- [ ] Task 5: Add route-level rate limiting to `POST /wifi/settings`
- [ ] Task 6: Prevent demo seeding in production
- [ ] Task 7: Provide properly padded maskable PWA icons
- [ ] Task 8: Align `composer.json` PHP constraint with the project runtime

### Checkpoint: Phase 1

- [ ] All Phase 1 tests pass
- [ ] `vendor/bin/pint --dirty --format agent` passes
- [ ] `vendor/bin/phpstan analyse --memory-limit=1G` passes
- [ ] `npm run build` succeeds
- [ ] Review with human before proceeding

## Phase 2: GenieACS NBI alignment

- [ ] Task 9: Add the NBI "Retrieve devices" operation
- [ ] Task 10: Align API client endpoints and task payload with real NBI
- [ ] Task 11: Normalize real NBI device payloads and online status
- [ ] Task 12: Thread the SSID parameter path through the GenieACS contract
- [ ] Task 13: Resolve mappings and pass the SSID path from callers

### Checkpoint: Phase 2

- [ ] GenieACS unit tests pass
- [ ] Mock driver feature tests pass
- [ ] `vendor/bin/pint --dirty --format agent` passes
- [ ] `vendor/bin/phpstan analyse --memory-limit=1G` passes
- [ ] Review NBI assumptions against the client's GenieACS version

## Phase 3: Router information refresh and SRS gaps

- [ ] Task 14: Move router information refresh to a queued job and isolate failures
- [ ] Task 15: Display the router MAC address
- [ ] Task 16: Explain pending requests waiting for the router
- [ ] Task 17: Verify and test the account page
- [ ] Task 18: Add router-specific validation restriction columns
- [ ] Task 19: Expose mapping restrictions in the admin mapping UI
- [ ] Task 20: Apply mapping restrictions in `ChangeWifiRequest`
- [ ] Task 21: Implement a database backup command and schedule
- [ ] Task 22: Add a manual PWA device-testing checklist
- [ ] Task 23: Restore the PWA installation guide page

### Checkpoint: Phase 3

- [ ] All Phase 3 tests pass
- [ ] `vendor/bin/pint --dirty --format agent` passes
- [ ] `vendor/bin/phpstan analyse --memory-limit=1G` passes
- [ ] `npm run build` succeeds
- [ ] Manual review of admin mapping fields and backup command

## Phase 4: Documentation reconciliation

- [ ] Task 24: Reconcile `docs/roadmap.md`, `docs/manual.md`, and `docs/issues.md`

### Checkpoint: Complete

- [ ] All acceptance criteria met
- [ ] `php artisan test --compact` passes
- [ ] `vendor/bin/pint --dirty --format agent` passes
- [ ] `vendor/bin/phpstan analyse --memory-limit=1G` passes
- [ ] `npm run build` succeeds
- [ ] `php artisan route:list --except-vendor` matches the manual route map
- [ ] Ready for review
