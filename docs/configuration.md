# Configuration

## Publish Config

```bash
php artisan vendor:publish --tag=verifications-config
```

Creates `config/verifications.php`:

```php
<?php

use Whilesmart\Verifications\Models\Verification;

return [
    /*
    |--------------------------------------------------------------------------
    | Custom Model
    |--------------------------------------------------------------------------
    |
    | Replace the default Verification model with your own.
    | Must extend Whilesmart\Verifications\Models\Verification.
    |
    */
    'model' => Verification::class,

    /*
    |--------------------------------------------------------------------------
    | UUIDs
    |--------------------------------------------------------------------------
    |
    | Use UUIDs instead of auto-incrementing IDs for the verifications table.
    |
    */
    'uuids' => (bool) env('VERIFICATIONS_UUIDS', false),

    /*
    |--------------------------------------------------------------------------
    | Default Purpose
    |--------------------------------------------------------------------------
    |
    | The default verification purpose when creating a new record.
    |
    */
    'default_purpose' => env('VERIFICATIONS_DEFAULT_PURPOSE', 'identity'),

    /*
    |--------------------------------------------------------------------------
    | Register Routes
    |--------------------------------------------------------------------------
    |
    | Whether to automatically register the package routes.
    | Set to false if you want to manually define routes.
    |
    */
    'register_routes' => env('VERIFICATIONS_REGISTER_ROUTES', true),

    /*
    |--------------------------------------------------------------------------
    | Route Prefix
    |--------------------------------------------------------------------------
    |
    | The URL prefix for all package routes.
    | Default: 'api' (routes at /api/verifications)
    |
    */
    'route_prefix' => env('VERIFICATIONS_ROUTE_PREFIX', 'api'),

    /*
    |--------------------------------------------------------------------------
    | Route Middleware
    |--------------------------------------------------------------------------
    |
    | Middleware to protect the verification endpoints.
    | Must be an array of middleware names.
    |
    */
    'route_middleware' => ['api', 'auth:sanctum'],

    /*
    |--------------------------------------------------------------------------
    | Table Name
    |--------------------------------------------------------------------------
    |
    | Custom table name for the verifications table.
    |
    */
    'table' => env('VERIFICATIONS_TABLE', 'verifications'),
];
```

## Environment Variables

```env
# Use UUIDs instead of integer IDs
VERIFICATIONS_UUIDS=true

# Default verification purpose
VERIFICATIONS_DEFAULT_PURPOSE=identity

# Disable auto route registration
VERIFICATIONS_REGISTER_ROUTES=false

# Change route prefix
VERIFICATIONS_ROUTE_PREFIX=api

# Custom table name
VERIFICATIONS_TABLE=verifications
```

## UUID Configuration

When `'uuids' => true`:
- Migration uses `uuid()` primary key
- Polymorphic relations use `uuidMorphs()` / `nullableUuidMorphs()`
- Model returns `string` key type
- Requires MySQL 8.0+ or PostgreSQL

## Custom Model

Extend the base model to add features:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Whilesmart\Verifications\Models\Verification as BaseVerification;

class Verification extends BaseVerification
{
    use SoftDeletes;

    // Add custom scopes, accessors, etc.
}
```

```php
// config/verifications.php
'model' => \App\Models\Verification::class,
```

Then publish and modify migrations:

```bash
php artisan vendor:publish --tag=verifications-migrations
```

## Custom Routes

If `register_routes => false`, manually register in `routes/api.php`:

```php
use Whilesmart\Verifications\Http\Controllers\VerificationController;

Route::prefix('verifications')->middleware(config('verifications.route_middleware'))->group(function () {
    Route::apiResource('/', VerificationController::class);
    Route::post('/{verification}/approve', [VerificationController::class, 'approve']);
    Route::post('/{verification}/reject', [VerificationController::class, 'reject']);
    Route::post('/{verification}/reset', [VerificationController::class, 'reset']);
});
```

## Default Purpose

Common purposes:
- `identity` — KYC / identity verification
- `business` — Business entity verification
- `address` — Address proof verification
- `payout_account` — Bank/payout account verification
- `tax` — Tax document verification

Change default in config or `.env`.