# Quick Start

## 1. Add Trait to Verifiable Model

```php
use Whilesmart\Verifications\Traits\HasVerifications;

class User extends Model
{
    use HasVerifications;
}
```

## 2. Run Migrations

```bash
php artisan migrate
```

## 3. Create a Verification Request

```php
use Whilesmart\Verifications\Models\Verification;
use Whilesmart\Verifications\Enums\VerificationStatus;

$user = User::find(1);

$verification = Verification::create([
    'owner_type' => 'App\Models\Team',
    'owner_id' => 5,
    'verifiable_type' => User::class,
    'verifiable_id' => $user->id,
    'purpose' => 'identity',
    'status' => VerificationStatus::Pending,
    'reference' => 'credflare_12345',
    'provider' => 'Credflare',
    'submitted_at' => now(),
]);
```

## 4. Check Verification Status

```php
// Any approved verification?
$user->isVerified(); // true/false

// Approved for specific purpose?
$user->isVerified('business'); // true/false

// Get all verifications
$user->verifications; // Collection

// Get latest verification
$user->latestVerification; // Verification|null
```

## 5. Approve/Reject via API

```bash
# Approve
curl -X POST /api/verifications/{id}/approve \
  -H "Authorization: Bearer {token}" \
  -d '{"reference": "credflare_12345", "notes": "Approved"}'

# Reject
curl -X POST /api/verifications/{id}/reject \
  -H "Authorization: Bearer {token}" \
  -d '{"notes": "Document blurry"}'

# Reset to pending
curl -X POST /api/verifications/{id}/reset \
  -H "Authorization: Bearer {token}"
```

## 6. Listen for Events

```php
// In EventServiceProvider
protected $listen = [
    \Whilesmart\Verifications\Events\VerificationApproved::class => [
        \App\Listeners\NotifyUserOfVerification::class,
    ],
    \Whilesmart\Verifications\Events\VerificationRejected::class => [
        \App\Listeners\NotifyUserOfRejection::class,
    ],
];
```