# Authorization & Tenancy

## Overview

Every verification record is **owner-scoped**. This means:
- Each verification belongs to an **owner** (tenant, team, organization)
- Users can only access verifications for owners they're authorized for
- Authorization is enforced via `whilesmart/eloquent-owner-access`

## Owner Authorizer

The package requires an `OwnerAuthorizer` binding in your app:

```php
// AppServiceProvider.php
use Whilesmart\OwnerAccess\Contracts\OwnerAuthorizer;
use App\Authorization\MyOwnerAuthorizer;

public function register(): void
{
    $this->app->bind(OwnerAuthorizer::class, MyOwnerAuthorizer::class);
}
```

## Implementing OwnerAuthorizer

```php
namespace App\Authorization;

use Whilesmart\OwnerAccess\Contracts\OwnerAuthorizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class MyOwnerAuthorizer implements OwnerAuthorizer
{
    /**
     * Get all owners the user can access.
     */
    public function getAccessibleOwners(Model $user): \Illuminate\Database\Eloquent\Collection
    {
        // Example: User belongs to teams
        return $user->teams()->get();

        // Or: User has direct owner relationships
        // return $user->owners()->get();
    }

    /**
     * Check if user can access a specific owner.
     */
    public function canAccess(Model $user, Model $owner): bool
    {
        return $this->getAccessibleOwners($user)->contains('id', $owner->id);
    }
}
```

## How It Works

### Controller Enforcement

Every controller action uses `AuthorizesOwnerController` trait:

```php
// VerificationController
use AuthorizesOwnerController;

// In index():
$query = $this->scopeAccessibleOwners($model::query(), $request->user());

// In show/update/destroy/approve/reject/reset:
$this->authorizeAccessTo($verification, $request->user());
```

### Query Scoping

```php
// Only returns verifications for owners the user can access
$verifications = Verification::whereHasOwnerAccess($user)->get();
```

### Creating Verifications

When creating via API, owner fields are automatically set from the authenticated user's context:

```php
// POST /api/verifications
{
    "verifiable_type": "App\\Models\\User",
    "verifiable_id": 1,
    "purpose": "identity"
}
// owner_type and owner_id auto-set from OwnerAuthorizer
```

## Multi-Tenancy Patterns

### Pattern 1: Team-Based

```php
class User extends Model
{
    public function teams()
    {
        return $this->belongsToMany(Team::class);
    }
}

class MyOwnerAuthorizer implements OwnerAuthorizer
{
    public function getAccessibleOwners(Model $user): Collection
    {
        return $user->teams;
    }
}
```

### Pattern 2: Direct Ownership

```php
class User extends Model
{
    public function ownedEntities()
    {
        return $this->morphMany(Entity::class, 'owner');
    }
}

class MyOwnerAuthorizer implements OwnerAuthorizer
{
    public function getAccessibleOwners(Model $user): Collection
    {
        return $user->ownedEntities;
    }
}
```

### Pattern 3: Role-Based (Super Admin)

```php
class MyOwnerAuthorizer implements OwnerAuthorizer
{
    public function getAccessibleOwners(Model $user): Collection
    {
        if ($user->hasRole('super-admin')) {
            return Entity::all(); // Access all owners
        }
        return $user->teams;
    }
}
```

## Verifiable Model

The **verifiable** is the subject being verified (User, Workspace, etc.). It doesn't need to be owned by the same owner — the package handles cross-owner verification:

```php
// Team A verifies User B (who belongs to Team B)
Verification::create([
    'owner_type' => Team::class,      // Team A (the verifier)
    'owner_id' => 5,
    'verifiable_type' => User::class, // User B (the subject)
    'verifiable_id' => 10,
    'purpose' => 'identity',
]);
```

## Testing Authorization

```php
test('user can only see verifications for their teams', function () {
    $user = User::factory()->create();
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();

    $user->teams()->attach($teamA);

    $verificationA = Verification::factory()->create(['owner_id' => $teamA->id]);
    $verificationB = Verification::factory()->create(['owner_id' => $teamB->id]);

    $response = $this->actingAs($user)->getJson('/api/verifications');

    $response->assertJsonCount(1, 'data.data');
    $response->assertJsonPath('data.data.0.id', $verificationA->id);
});
```

## Customizing Authorization

Override in controller if needed:

```php
class CustomVerificationController extends VerificationController
{
    protected function authorizeAccessTo($verification, $user): void
    {
        // Custom logic: allow if user is the verifiable subject
        if ($verification->verifiable_id === $user->id &&
            $verification->verifiable_type === get_class($user)) {
            return;
        }
        parent::authorizeAccessTo($verification, $user);
    }
}
```

Then register custom controller in routes.