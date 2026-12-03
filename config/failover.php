<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Failover and Node Recovery Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration options for node heartbeats, health monitoring, replication,
    | and automatic high-availability failover.
    |
    */

    'enabled' => env('FAILOVER_ENABLED', true),

    // Heartbeat interval expected from nodes in seconds
    'heartbeat_interval' => (int) env('HEARTBEAT_INTERVAL', 5),

    // Node is considered offline if no heartbeat within this timeout (seconds)
    'heartbeat_timeout' => (int) env('FAILOVER_HEARTBEAT_TIMEOUT', 30),

    // Probe timeout for direct HTTP checks to /api/health
    'http_probe_timeout' => (int) env('FAILOVER_PROBE_TIMEOUT', 6),

    // Atomic lock timeout in seconds to prevent failover race conditions
    'lock_ttl' => (int) env('FAILOVER_LOCK_TTL', 10),

    // Maximum attempts before declaring failover impossible
    'max_retries' => (int) env('FAILOVER_MAX_RETRIES', 3),

    // Whether to replicate deployment ZIP to all standby nodes immediately
    'replicate_on_deploy' => env('FAILOVER_REPLICATE_ON_DEPLOY', true),

    // Ingress proxy timeout when forwarding traffic to active node
    'ingress_proxy_timeout' => (int) env('INGRESS_PROXY_TIMEOUT', 15),
];
