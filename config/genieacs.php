<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default GenieACS Driver
    |--------------------------------------------------------------------------
    |
    | The mock driver is the default for development and CI. The API driver
    | is selected with GENIEACS_DRIVER=api once NBI access is available.
    |
    */

    'driver' => env('GENIEACS_DRIVER', 'mock'),

    /*
    |--------------------------------------------------------------------------
    | GenieACS NBI Connection
    |--------------------------------------------------------------------------
    |
    | Real API credentials and endpoints are supplied in Phase 10.
    |
    */

    'base_url' => env('GENIEACS_BASE_URL', 'http://127.0.0.1'),
    'nbi_port' => env('GENIEACS_NBI_PORT', 7557),
    'username' => env('GENIEACS_USERNAME'),
    'password' => env('GENIEACS_PASSWORD'),
    'connect_timeout' => env('GENIEACS_CONNECT_TIMEOUT', 10),
    'http_timeout_seconds' => env('GENIEACS_HTTP_TIMEOUT_SECONDS', 60),

    /*
    |--------------------------------------------------------------------------
    | Job Execution and Uniqueness
    |--------------------------------------------------------------------------
    |
    | The queue job timeout must exceed the HTTP timeout so a job is never
    | killed while an NBI request is still in flight. Uniqueness is bounded
    | so a stale cache lock cannot suppress a job indefinitely.
    |
    */

    'job_timeout_seconds' => env('GENIEACS_JOB_TIMEOUT_SECONDS', 70),
    'unique_for_seconds' => env('GENIEACS_UNIQUE_FOR_SECONDS', 300),

    /*
    |--------------------------------------------------------------------------
    | Task Timing
    |--------------------------------------------------------------------------
    |
    | Business values recorded in the Phase 0 decision record. The task
    | deadline is derived from the retry budget so every configured retry
    | is reachable before the request times out.
    |
    */

    'task_timeout_seconds' => env('GENIEACS_TASK_TIMEOUT_SECONDS', 60),
    'online_threshold_seconds' => env('GENIEACS_ONLINE_THRESHOLD_SECONDS', 300),
    'router_info_cache_seconds' => env('GENIEACS_ROUTER_INFO_CACHE_SECONDS', 60),
    'retry_count' => env('GENIEACS_RETRY_COUNT', 3),
    'retry_intervals_seconds' => array_map(
        'intval',
        explode(',', (string) env('GENIEACS_RETRY_INTERVALS_SECONDS', '10,30,60')),
    ),
    'password_replay_ttl_seconds' => env('GENIEACS_PASSWORD_REPLAY_TTL_SECONDS', 120),

    /*
    |--------------------------------------------------------------------------
    | Administrator Retry Cap
    |--------------------------------------------------------------------------
    |
    | The maximum number of times an administrator may retry a failed or
    | timed-out request that still has a GenieACS task to resume.
    |
    */

    'admin_retry_limit' => env('GENIEACS_ADMIN_RETRY_LIMIT', 3),

    /*
    |--------------------------------------------------------------------------
    | Stale Pending Request Sweeper
    |--------------------------------------------------------------------------
    |
    | Pending requests older than this budget are timed out by the scheduled
    | sweeper. The default matches the task deadline derived from the retry
    | budget so a worker that never starts cannot remain Pending forever.
    |
    */

    'stale_pending_timeout_seconds' => env(
        'GENIEACS_STALE_PENDING_TIMEOUT_SECONDS',
        max(array_sum(explode(',', (string) env('GENIEACS_RETRY_INTERVALS_SECONDS', '10,30,60'))), (int) env('GENIEACS_TASK_TIMEOUT_SECONDS', 60)),
    ),

];
