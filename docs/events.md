# Events

The package emits three events for integration with your application.

## Event Classes

| Event | Dispatched When |
|-------|-----------------|
| `Whilesmart\Verifications\Events\VerificationSubmitted` | Verification created (status → pending) |
| `Whilesmart\Verifications\Events\VerificationApproved` | Verification approved |
| `Whilesmart\Verifications\Events\VerificationRejected` | Verification rejected |

## Event Structure

All events have a public `$verification` property:

```php
class VerificationSubmitted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Verification $verification
    ) {}
}
```

## Registering Listeners

In `app/Providers/EventServiceProvider.php`:

```php
protected $listen = [
    \Whilesmart\Verifications\Events\VerificationSubmitted::class => [
        \App\Listeners\LogVerificationSubmitted::class,
    ],
    \Whilesmart\Verifications\Events\VerificationApproved::class => [
        \App\Listeners\NotifyUserVerified::class,
        \App\Listeners\SyncVerificationToExternal::class,
    ],
    \Whilesmart\Verifications\Events\VerificationRejected::class => [
        \App\Listeners\NotifyUserRejected::class,
    ],
];
```

## Example Listeners

### Notify User on Approval

```php
namespace App\Listeners;

use Whilesmart\Verifications\Events\VerificationApproved;
use App\Notifications\VerificationApprovedNotification;

class NotifyUserVerified
{
    public function handle(VerificationApproved $event): void
    {
        $verifiable = $event->verification->verifiable;

        if ($verifiable && method_exists($verifiable, 'notify')) {
            $verifiable->notify(new VerificationApprovedNotification($event->verification));
        }
    }
}
```

### Sync to External System

```php
namespace App\Listeners;

use Whilesmart\Verifications\Events\VerificationApproved;
use App\Services\ComplianceService;

class SyncVerificationToExternal
{
    public function __construct(protected ComplianceService $compliance) {}

    public function handle(VerificationApproved $event): void
    {
        $this->compliance->sync([
            'verification_id' => $event->verification->id,
            'purpose' => $event->verification->purpose,
            'reference' => $event->verification->reference,
            'verifiable' => $event->verification->verifiable,
        ]);
    }
}
```

## Accessing Event Data

```php
$event->verification->id;
$event->verification->purpose;        // 'identity', 'business', etc.
$event->verification->status;         // VerificationStatus::Approved
$event->verification->reference;      // External KYC ID
$event->verification->provider;       // 'Credflare', 'Stripe', etc.
$event->verification->verifiable;     // The User/Workspace/etc.
$event->verification->owner;          // The tenant/team
$event->verification->reviewer;       // Who approved/rejected
$event->verification->metadata['history']; // Full audit trail
```

## Queueing Listeners

For heavy operations, implement `ShouldQueue`:

```php
use Illuminate\Contracts\Queue\ShouldQueue;

class SyncVerificationToExternal implements ShouldQueue
{
    // ...
}
```

## Testing Events

```php
Event::fake();

$verification->transitionTo(VerificationStatus::Approved, $user);

Event::assertDispatched(VerificationApproved::class, function ($e) use ($verification) {
    return $e->verification->id === $verification->id;
});
```