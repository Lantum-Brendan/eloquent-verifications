# Status Transitions

## VerificationStatus Enum

```php
enum VerificationStatus: string
{
    case Unverified = 'unverified';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function isTerminal(): bool
    {
        return $this === self::Approved || $this === self::Rejected;
    }
}
```

## Status Flow

```
unverified (initial)
    │
    ▼
pending (submitted for review)
    │
    ├──► approved (terminal)
    │
    ├──► rejected (terminal)
    │
    └──► reset → pending
```

## Transition Rules

| From | To | Method | Event |
|------|-----|--------|-------|
| unverified | pending | Create / `reset()` | `VerificationSubmitted` |
| pending | approved | `approve()` | `VerificationApproved` |
| pending | rejected | `reject()` | `VerificationRejected` |
| approved | pending | `reset()` | — |
| rejected | pending | `reset()` | — |
| *any* | pending | `reset()` | — |

## Using the Transition Method

The `Verification` model provides a `transitionTo()` method:

```php
use Whilesmart\Verifications\Models\Verification;
use Whilesmart\Verifications\Enums\VerificationStatus;

$verification = Verification::find(1);

// Approve with reviewer, reference, notes
$verification->transitionTo(
    VerificationStatus::Approved,
    $reviewer,      // Model that approved
    'credflare_12345', // external reference
    'Documents verified' // notes
);

// Reject
$verification->transitionTo(
    VerificationStatus::Rejected,
    $reviewer,
    null,
    'Document blurry'
);

// Reset to pending
$verification->transitionTo(VerificationStatus::Pending);
```

## What `transitionTo()` Does

1. Appends to `metadata.history`:
   ```json
   {
     "from": "pending",
     "to": "approved",
     "by": "App\\Models\\User:1",
     "at": "2024-01-15T10:30:00Z",
     "notes": "Documents verified"
   }
   ```
2. Updates `status`
3. Associates `reviewer` (polymorphic)
4. Sets `reviewed_at` = now
5. Updates `reference` and `notes` if provided
6. Saves the model

## Via API Endpoints

| Endpoint | Status Change | Body |
|----------|---------------|------|
| `POST /verifications/{id}/approve` | → `approved` | `{reference?, notes?}` |
| `POST /verifications/{id}/reject` | → `rejected` | `{reference?, notes?}` |
| `POST /verifications/{id}/reset` | → `pending` | `{}` |

## Checking Status

```php
$verification->isApproved(); // true if status === approved
$verification->isPending();  // true if status === pending
$verification->status->isTerminal(); // true if approved or rejected
```

## History Access

```php
$history = $verification->metadata['history'] ?? [];

foreach ($history as $entry) {
    echo "{$entry['from']} → {$entry['to']} by {$entry['by']} at {$entry['at']}";
    if ($entry['notes']) echo " — {$entry['notes']}";
}
```