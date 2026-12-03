<?php

return [
    /*
    |--------------------------------------------------------------------------
    | EcoHost cluster configuration
    |--------------------------------------------------------------------------
    |
    | Central home for cluster-wide settings. The cluster shared secret has
    | intentionally NO default value: when COCALC_SECRET_KEY is not set,
    | every node-authentication path fails closed instead of silently
    | trusting a well-known fallback secret.
    |
    */

    // Shared secret authenticating the master against compute nodes /
    // receiver agents. No default — see note above.
    'cluster_token' => env('COCALC_SECRET_KEY'),

    // Default receiver URL used when no node record provides one.
    'receiver_url' => env('COCALC_RECEIVER_URL', 'http://localhost:9000'),

    // Optional PEM CA bundle used to verify TLS to self-signed nodes.
    // When empty, the system CA bundle is used. TLS verification is
    // never disabled for node traffic.
    'node_ca_bundle' => env('ECOHOST_NODE_CA_BUNDLE'),

    'cluster_name' => env('ECOHOST_CLUSTER_NAME', 'EcoHost Primary'),

    'root_domain' => env('ECOHOST_ROOT_DOMAIN', 'ecohost.local'),

    // Rate limits (requests per minute, per IP unless noted otherwise).
    'ingress_rate_limit_per_minute' => (int) env('INGRESS_RATE_LIMIT_PER_MINUTE', 300),
    'api_rate_limit_per_minute' => (int) env('API_RATE_LIMIT_PER_MINUTE', 120),
    'login_rate_limit_per_minute' => (int) env('LOGIN_RATE_LIMIT_PER_MINUTE', 5),
    'register_rate_limit_per_minute' => (int) env('REGISTER_RATE_LIMIT_PER_MINUTE', 5),
    'node_api_rate_limit_per_minute' => (int) env('NODE_API_RATE_LIMIT_PER_MINUTE', 60),
];
