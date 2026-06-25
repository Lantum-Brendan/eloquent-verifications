# Installation

## Requirements

- PHP 8.2+
- Laravel 11.x or 12.x
- `whilesmart/eloquent-owner-access` ^1.0 (for authorization)

## Install via Composer

```bash
composer require whilesmart/eloquent-verifications
```

The service provider is auto-discovered.

## Run Migrations

```bash
php artisan migrate
```

This creates the `verifications` table with:
- Polymorphic `owner` (tenant scope)
- Polymorphic `verifiable` (the subject being verified)
- Polymorphic `reviewer` (who reviewed)
- `purpose` (identity, business, address, payout_account, etc.)
- `status` (unverified, pending, approved, rejected)
- `reference` & `provider` (external KYC service linkage)
- `metadata.history` (audit trail of status changes)
- Soft deletes

## Publish Config (Optional)

```bash
php artisan vendor:publish --tag=verifications-config
```

Creates `config/verifications.php` with:
- Custom model, UUIDs, default purpose
- Route registration, prefix, middleware
- Custom table name

## Publish Migrations (Optional)

```bash
php artisan vendor:publish --tag=verifications-migrations
```

Edit migrations if you need custom columns.