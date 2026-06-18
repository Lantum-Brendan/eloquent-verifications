<?php

use Whilesmart\Verifications\Models\Verification;

return [
    // The Verification model. Override with your own (extending the package
    // model or implementing the same surface) to add fields, casts, or behaviour.
    'model' => Verification::class,

    // Use UUID primary keys (and uuid morph columns) instead of auto-incrementing
    // integers. Must be set before the migration runs. Assumes the owner /
    // verifiable models also use UUID keys.
    'uuids' => (bool) env('VERIFICATIONS_UUIDS', false),

    // Default purpose applied when a verification is created without one.
    'default_purpose' => env('VERIFICATIONS_DEFAULT_PURPOSE', 'identity'),

    'register_routes' => env('VERIFICATIONS_REGISTER_ROUTES', true),
    'route_prefix' => env('VERIFICATIONS_ROUTE_PREFIX', 'api'),
    'route_middleware' => ['api', 'auth:sanctum'],
    'table' => env('VERIFICATIONS_TABLE', 'verifications'),
];
