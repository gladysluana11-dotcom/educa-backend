<?php

/*
| CORS para la API (Bearer Token: no se usan cookies, supports_credentials = false).
| Orígenes permitidos por variable de entorno, separados por coma:
|   CORS_ALLOWED_ORIGINS=https://TU-APP.vercel.app,http://localhost:5173
| Para previews de Vercel (opcional), un patrón regex:
|   CORS_ALLOWED_ORIGINS_PATTERNS=#^https://TU-APP(-[a-z0-9-]+)?\.vercel\.app$#
*/
$lista = fn (string $v) => array_values(array_filter(array_map('trim', explode(',', $v))));

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => $lista(env('CORS_ALLOWED_ORIGINS', 'http://localhost:5173,http://127.0.0.1:5173')),
    'allowed_origins_patterns' => $lista(env('CORS_ALLOWED_ORIGINS_PATTERNS', '')),
    'allowed_headers' => ['*'],
    'exposed_headers' => ['Content-Disposition'],
    'max_age' => 3600,
    'supports_credentials' => false,
];
