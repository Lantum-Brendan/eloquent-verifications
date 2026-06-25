# HasVerifications Trait

Add to any model that can be verified.

## Usage

```php
use Whilesmart\Verifications\Traits\HasVerifications;

class User extends Model
{
    use HasVerifications;
}

class Workspace extends Model
{
    use HasVerifications;
}
```

## Methods

### `verifications(): MorphMany`

Returns all verification records for this model.

```php
$user->verifications()->get();
$user->verifications()->where('purpose', 'business')->get();
```

### `latestVerification(): MorphOne`

Returns the most recent verification (by `created_at`).

```php
$latest = $user->latestVerification;
$latest?->status; // VerificationStatus
```

### `isVerified(?string $purpose = null): bool`

Checks if the model has an **approved** verification.

```php
// Any approved verification
$user->isVerified(); // true/false

// Approved for specific purpose
$user->isVerified('identity');   // true/false
$user->isVerified('business');   // true/false
$user->isVerified('address');    // true/false
```

## Polymorphic Relationship

The trait uses a polymorphic `verifiable` relationship, so any model can use it:

```php
Verification::create([
    'verifiable_type' => User::class,
    'verifiable_id' => 1,
    // ...
]);

Verification::create([
    'verifiable_type' => Workspace::class,
    'verifiable_id' => 5,
    // ...
]);
```

## Query Scopes

```php
// Verifications for a specific owner (tenant)
Verification::where('owner_type', Team::class)
    ->where('owner_id', 1)
    ->get();

// By purpose
Verification::where('purpose', 'business')->get();

// By status
Verification::where('status', VerificationStatus::Approved)->get();
```

## Example: Verification Workflow

```php
class User extends Model
{
    use HasVerifications;

    public function requestIdentityVerification(): Verification
    {
        return Verification::create([
            'owner_type' => $this->currentTeam?->getMorphClass(),
            'owner_id' => $this->currentTeam?->getKey(),
            'verifiable_type' => self::class,
            'verifiable_id' => $this->id,
            'purpose' => 'identity',
            'status' => VerificationStatus::Pending,
            'submitted_at' => now(),
        ]);
    }

    public function isIdentityVerified(): bool
    {
        return $this->isVerified('identity');
    }
}
```