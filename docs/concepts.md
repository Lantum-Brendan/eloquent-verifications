# Concepts

## Core Entities

| Entity | Description |
|--------|-------------|
| **Owner** | The tenant/account that owns the verification record. Scoped via `whilesmart/eloquent-owner-access`. |
| **Verifiable** | The subject being verified (User, Workspace, SubAccount, etc.). Any model can be verified. |
| **Purpose** | What is being verified: `identity`, `business`, `address`, `payout_account`, or custom strings. |
| **Status** | Lifecycle state: `unverified` → `pending` → `approved` / `rejected`. |

## Status Flow

```
unverified (initial) → pending (submitted) → approved / rejected
                                    ↓
                              reset → pending
```

## Verification Record

Each verification stores:

| Field | Description |
|-------|-------------|
| `purpose` | Verification type (default: `identity`) |
| `status` | `VerificationStatus` enum |
| `reference` | External KYC verification ID (e.g., Credflare ID) |
| `provider` | External provider name |
| `notes` | Internal notes from reviewer |
| `submitted_at` | When submitted for review |
| `reviewed_at` | When last reviewed |
| `metadata.history` | Audit trail array of status transitions |

## History Entry Structure

```json
{
  "from": "pending",
  "to": "approved",
  "by": "App\\Models\\User:1",
  "at": "2024-01-15T10:30:00Z",
  "notes": "Documents verified"
}
```

## Owner Scoping

Every verification belongs to an **owner** (tenant). The `OwnerAuthorizer` from `whilesmart/eloquent-owner-access` controls access:
- Users can only see verifications for owners they're authorized for
- Controllers enforce authorization on every action