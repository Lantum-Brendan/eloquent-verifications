# eloquent-verifications

Polymorphic verification records for Laravel. Attach KYC, business, address (or any
purpose-driven) verifications to **any** model, manage their lifecycle through a small
HTTP surface, and keep an auditable trail of every decision.

Built to the WhileSmart Laravel package conventions: owner-scoped via
[`whilesmart/eloquent-owner-access`](https://github.com/whilesmartphp/eloquent-owner-access),
fully tested with Orchestra Testbench.

## Install

```bash
composer require whilesmart/eloquent-verifications
php artisan migrate
```

Publish the config or migrations if you want to customise them:

```bash
php artisan vendor:publish --tag=verifications-config
php artisan vendor:publish --tag=verifications-migrations
```

## Concepts

- **owner** — the tenant that owns the record (scoped by owner-access).
- **verifiable** — the subject being verified (a user, sub-account, workspace, ...).
- **purpose** — what is being verified: `identity`, `business`, `address`, `payout_account`, ...
- **status** — `unverified` | `pending` | `approved` | `rejected` (a `VerificationStatus` enum).

A verification keeps a `reference` and `provider` for linking to an external KYC service
(e.g. a Credflare verification id), and records an audit trail of status changes in
`metadata.history`.

## Usage

Add the trait to any model that can be verified:

```php
use Whilesmart\Verifications\Traits\HasVerifications;

class User extends Model
{
    use HasVerifications;
}

$user->verifications;           // all verification records
$user->latestVerification;      // most recent
$user->isVerified();            // has an approved verification?
$user->isVerified('business');  // ... for a specific purpose
```

## API

Routes are registered under `verifications.route_prefix` (default `api`) and guarded by
`verifications.route_middleware` (default `['api', 'auth:sanctum']`).

| Method & path | Action |
|---|---|
| `GET /api/verifications` | List (filter by `owner_*`, `verifiable_*`, `purpose`, `status`, `q`) |
| `POST /api/verifications` | Create a request |
| `GET /api/verifications/{verification}` | Show |
| `PUT /api/verifications/{verification}` | Update reference/provider/notes/metadata |
| `DELETE /api/verifications/{verification}` | Soft delete |
| `POST /api/verifications/{verification}/approve` | Approve (accepts `reference`, `notes`) |
| `POST /api/verifications/{verification}/reject` | Reject (accepts `notes`) |
| `POST /api/verifications/{verification}/reset` | Back to pending |

Responses use the `{ "success": true, "data": ... }` envelope; index returns a paginated
collection, so clients read `data.data` and `data.meta`.

## Events

The package emits host-agnostic events for your app to bridge (send mail, sync state, ...):

- `Whilesmart\Verifications\Events\VerificationSubmitted`
- `Whilesmart\Verifications\Events\VerificationApproved`
- `Whilesmart\Verifications\Events\VerificationRejected`

## Configuration

`config/verifications.php` exposes `model`, `uuids`, `default_purpose`, `register_routes`,
`route_prefix`, `route_middleware`, and `table`.

## Authorization & tenancy

Every record is owner-scoped. The host app binds an `OwnerAuthorizer`
(from `whilesmart/eloquent-owner-access`) to decide who may read and write which owners'
records; the controller enforces it on every action.

## Development

```bash
make bootstrap                              # fetch package.mk from the dev image
docker compose run --rm app composer install
docker compose run --rm app composer test   # testbench package:test
docker compose run --rm app composer pint    # autofix style
```

## License

MIT © WhileSmart LTD
