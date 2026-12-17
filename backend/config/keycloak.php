<?php

// Keycloak single sign-on for students, reached via the frontend URL /keycloak.
// It is switched off as long as the issuer or the client id is missing.
return [
    // Realm URL, e.g. https://sso.example.org/realms/school
    'issuer' => env('KEYCLOAK_ISSUER'),
    'client_id' => env('KEYCLOAK_CLIENT_ID'),
    // Leave empty for a public client.
    'client_secret' => env('KEYCLOAK_CLIENT_SECRET'),
    // Must be registered in Keycloak as a valid redirect URI.
    'redirect_uri' => env('KEYCLOAK_REDIRECT_URI', rtrim((string) env('FRONTEND_URL'), '/').'/api/auth/keycloak/callback'),
];
