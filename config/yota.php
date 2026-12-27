<?php

return [
    'core_api_url' => rtrim((string) env('YOTA_CORE_API_URL', 'https://core.siyota.org/api/v1'), '/'),
    'service_token' => (string) env('SIYOTA_INTERNAL_SERVICE_TOKEN', 'siyota_internal_service_token_2027'),
    'access_url' => (string) env('SIYOTA_APP_ACCESS_URL', 'https://access.siyota.org'),

    'keycloak' => [
        'base_url' => rtrim((string) env('KEYCLOAK_BASE_URL', 'https://core.siyota.org'), '/'),
        'realm' => (string) env('KEYCLOAK_REALM', 'yota'),
        'client_id' => (string) env('KEYCLOAK_CLIENT_ID', 'yota-p'),
        'client_secret' => (string) env('KEYCLOAK_CLIENT_SECRET', ''),
        'redirect_uri' => (string) env('KEYCLOAK_REDIRECT_URI', 'https://p.siyota.org/auth/callback'),
        'idp_hint' => (string) env('KEYCLOAK_IDP_HINT', 'google'),
    ],
];
