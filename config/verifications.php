<?php

use Whilesmart\Verifications\Models\Verification;

return [
    'model' => Verification::class,
    'uuids' => (bool) env('VERIFICATIONS_UUIDS', false),
    'default_purpose' => env('VERIFICATIONS_DEFAULT_PURPOSE', 'identity'),
    'register_routes' => env('VERIFICATIONS_REGISTER_ROUTES', true),
    'route_prefix' => env('VERIFICATIONS_ROUTE_PREFIX', 'api'),
    'route_middleware' => ['api', 'auth:sanctum'],
    'table' => env('VERIFICATIONS_TABLE', 'verifications'),
];
