<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Network driver
    |--------------------------------------------------------------------------
    | fake  : no RADIUS or RouterOS side effect, safe for local/dev/CI (default)
    | radius: apply policy to the RADIUS SQL projection and optional RouterOS API
    |
    | Never switch this to "radius" on a developer machine or in CI.
    */
    'driver' => env('NETWORK_DRIVER', 'fake'),

    /*
    |--------------------------------------------------------------------------
    | Roles allowed to execute central network actions
    |--------------------------------------------------------------------------
    | Temporary legacy-role mapping until Agent A's permission catalog is
    | merged (network.device.manage, network.session.disconnect, ...).
    */
    'central_roles' => ['super_admin', 'admin', 'network_operator'],

    'partner_roles' => ['mitra', 'mitra_admin', 'mitra_billing', 'mitra_operator'],

    /*
    |--------------------------------------------------------------------------
    | Permission catalog (Agent A contract names)
    |--------------------------------------------------------------------------
    | Roles are mapped to granular network permissions so authorization no
    | longer depends on hard-coded role names in the services. "*" means every
    | permission in the catalog. A role absent from this map has no network
    | access at all (deny by default).
    */
    'permissions' => [
        'catalog' => [
            'network.device.view',
            'network.device.manage',
            'network.session.view',
            'network.session.disconnect',
            'network.usage.view',
            'network.outbox.manage',
            'network.credential.manage',
        ],
        'roles' => [
            'super_admin' => ['*'],
            'admin' => [
                'network.device.view', 'network.device.manage',
                'network.session.view', 'network.session.disconnect',
                'network.usage.view', 'network.outbox.manage',
                'network.credential.manage',
            ],
            'network_operator' => [
                'network.device.view', 'network.session.view',
                'network.session.disconnect', 'network.usage.view',
            ],
            'mitra' => ['network.usage.view'],
            'mitra_admin' => ['network.usage.view'],
            'mitra_billing' => ['network.usage.view'],
            'mitra_operator' => ['network.usage.view'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | RADIUS SQL projection
    |--------------------------------------------------------------------------
    | Connection name of the RADIUS database (separate role/schema). Null means
    | the projection adapter refuses to write (local/CI safety).
    */
    'radius' => [
        // Projection writers (policy/credentials) use RADIUS_DB_CONNECTION.
        'connection' => env('RADIUS_DB_CONNECTION'),
        // Accounting ingest must use a distinct least-privilege SELECT-only role.
        'accounting_connection' => env('RADIUS_ACCOUNTING_DB_CONNECTION'),
        // FreeRADIUS address a router must be pointed at, shown to operators on
        // the router registration page. Never the packet-source address.
        'server_address' => env('RADIUS_SERVER_ADDRESS'),
        'tables' => [
            'check' => 'radcheck',
            'reply' => 'radreply',
            'group_check' => 'radgroupcheck',
            'group_reply' => 'radgroupreply',
            'user_group' => 'radusergroup',
            'accounting' => 'radacct',
        ],
        // USP: the SQL module version pinned by the ops team. Documented, not enforced.
        'schema_version' => env('RADIUS_SCHEMA_VERSION', '3.2.x'),
        // Enroll credentials in a separate secured path; this adapter only manages policy.
        'manage_credentials' => (bool) env('RADIUS_MANAGE_CREDENTIALS', false),
        'credential_min_length' => (int) env('RADIUS_CREDENTIAL_MIN_LENGTH', 10),
        'credential_attribute' => env('RADIUS_CREDENTIAL_ATTRIBUTE', 'Cleartext-Password'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Monitoring thresholds (network:health-check)
    |--------------------------------------------------------------------------
    | The health check exits non-zero when any threshold is breached so cron or
    | an external uptime probe can alert without a full metrics stack.
    */
    'monitoring' => [
        'outbox_pending_max' => (int) env('NETWORK_ALERT_OUTBOX_PENDING_MAX', 50),
        'outbox_dead_letter_max' => (int) env('NETWORK_ALERT_DEAD_LETTER_MAX', 0),
        // A pending outbox row older than this means the worker is not draining.
        'outbox_age_minutes_max' => (int) env('NETWORK_ALERT_OUTBOX_AGE_MINUTES', 15),
        'stale_sessions_max' => (int) env('NETWORK_ALERT_STALE_SESSIONS_MAX', 10),
        'last_sample_age_minutes_max' => (int) env('NETWORK_ALERT_SAMPLE_AGE_MINUTES', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | RouterOS management API
    |--------------------------------------------------------------------------
    | Disabled until the target RouterOS version and CoA/Disconnect behavior are
    | proven in the lab. Disabled => disconnect commands stay pending, never
    | reported as applied.
    */
    'routeros' => [
        'enabled' => (bool) env('ROUTEROS_API_ENABLED', false),
        'timeout_seconds' => (int) env('ROUTEROS_API_TIMEOUT', 5),
        'port' => (int) env('ROUTEROS_API_PORT', 8728),
    ],

    /*
    |--------------------------------------------------------------------------
    | MikroTik rate limit
    |--------------------------------------------------------------------------
    | RouterOS "rate-limit=rx/tx" is expressed from the router's perspective:
    | rx = traffic received from the client (customer upload) and tx = traffic
    | sent to the client (customer download). Direction MUST be re-verified on
    | the target RouterOS version before production use.
    */
    'rate_limit' => [
        'template' => env('NETWORK_RATE_LIMIT_TEMPLATE', ':uploadM/:downloadM'),
        'include_burst' => (bool) env('NETWORK_RATE_LIMIT_BURST', false),
        'burst_template' => ':downloadM/:uploadM/:downloadM/:uploadM',
    ],

    'outbox' => [
        'max_attempts' => (int) env('NETWORK_OUTBOX_MAX_ATTEMPTS', 8),
        'retry_base_seconds' => (int) env('NETWORK_OUTBOX_RETRY_BASE', 30),
        'retry_max_seconds' => (int) env('NETWORK_OUTBOX_RETRY_MAX', 3600),
        'stale_lock_minutes' => (int) env('NETWORK_OUTBOX_STALE_LOCK', 10),
    ],

    'accounting' => [
        'calculation_version' => (int) env('NETWORK_ACCOUNTING_VERSION', 1),
        // Day boundary for customer/partner usage buckets. ISP billing days
        // follow the operator's timezone, not UTC.
        'timezone' => env('NETWORK_USAGE_TIMEZONE', 'Asia/Jakarta'),
        // Sessions without a Stop record are reconciled after this idle window.
        'stale_after_minutes' => (int) env('NETWORK_SESSION_STALE_MINUTES', 90),
        // Samples closer together than this are still accepted but flagged.
        'min_interim_seconds' => (int) env('NETWORK_ACCOUNTING_MIN_INTERIM', 30),
    ],

];
