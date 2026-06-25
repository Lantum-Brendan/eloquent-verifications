# API Endpoints

## Base URL

Default: `/api/verifications`
Configurable via `config('verifications.route_prefix')`.

## Authentication

All endpoints require authentication. Configure in `config/verifications.php`:

```php
'route_middleware' => ['api', 'auth:sanctum'],
```

## Authorization

Every request is owner-scoped. The `OwnerAuthorizer` (from `whilesmart/eloquent-owner-access`) must be bound in your app to determine which owners the authenticated user can access.

## Endpoints

### List Verifications

```
GET /api/verifications
```

**Query Parameters:**

| Parameter | Description |
|-----------|-------------|
| `owner_type` | Filter by owner model class (requires `owner_id`) |
| `owner_id` | Filter by owner ID (requires `owner_type`) |
| `verifiable_type` | Filter by verifiable model class (requires `verifiable_id`) |
| `verifiable_id` | Filter by verifiable ID (requires `verifiable_type`) |
| `purpose` | Filter by purpose (e.g., `identity`, `business`) |
| `status` | Filter by status (`unverified`, `pending`, `approved`, `rejected`) |
| `q` | Search in `reference` (case-insensitive partial match) |
| `per_page` | Results per page (default: 25) |

**Example:**
```
GET /api/verifications?verifiable_type=App\Models\User&verifiable_id=1&purpose=identity
```

**Response:**
```json
{
  "success": true,
  "data": {
    "data": [
      {
        "id": 1,
        "owner_type": "App\\Models\\Team",
        "owner_id": 5,
        "verifiable_type": "App\\Models\\User",
        "verifiable_id": 1,
        "purpose": "identity",
        "status": "pending",
        "reference": "credflare_12345",
        "provider": "Credflare",
        "notes": null,
        "submitted_at": "2024-01-15T10:30:00Z",
        "reviewed_at": null,
        "metadata": {
          "history": []
        },
        "created_at": "2024-01-15T10:30:00Z",
        "updated_at": "2024-01-15T10:30:00Z"
      }
    ],
    "meta": {
      "current_page": 1,
      "per_page": 25,
      "total": 1
    }
  }
}
```

### Create Verification

```
POST /api/verifications
```

**Body (JSON):**

| Field | Required | Description |
|-------|----------|-------------|
| `owner_type` | Yes* | Owner model class |
| `owner_id` | Yes* | Owner model ID |
| `verifiable_type` | Yes | Verifiable model class |
| `verifiable_id` | Yes | Verifiable model ID |
| `purpose` | No | Default: `identity` |
| `reference` | No | External KYC reference ID |
| `provider` | No | External provider name |
| `notes` | No | Internal notes |
| `metadata` | No | Additional metadata |

*Owner fields are automatically set from the authenticated user's context via `OwnerAuthorizer`.

**Example:**
```json
POST /api/verifications
{
    "verifiable_type": "App\\Models\\User",
    "verifiable_id": 1,
    "purpose": "business",
    "reference": "stripe_kyc_abc123",
    "provider": "Stripe"
}
```

**Response:** 201 Created with `VerificationResource`.

### Show Verification

```
GET /api/verifications/{verification}
```

**Response:** Single `VerificationResource`.

### Update Verification

```
PUT /api/verifications/{verification}
```

**Body (JSON):** Partial update allowed.

| Field | Description |
|-------|-------------|
| `reference` | Update external reference |
| `provider` | Update provider name |
| `notes` | Update internal notes |
| `metadata` | Merge with existing metadata |

### Delete Verification (Soft Delete)

```
DELETE /api/verifications/{verification}
```

### Approve Verification

```
POST /api/verifications/{verification}/approve
```

**Body (JSON):**

| Field | Required | Description |
|-------|----------|-------------|
| `reference` | No | External reference ID |
| `notes` | No | Approval notes |

**Effect:** Status → `approved`, dispatches `VerificationApproved` event.

### Reject Verification

```
POST /api/verifications/{verification}/reject
```

**Body (JSON):**

| Field | Required | Description |
|-------|----------|-------------|
| `reference` | No | External reference ID |
| `notes` | No | Rejection reason |

**Effect:** Status → `rejected`, dispatches `VerificationRejected` event.

### Reset to Pending

```
POST /api/verifications/{verification}/reset
```

**Body:** Empty.

**Effect:** Status → `pending`, no event dispatched.

## Response Format

All responses use the envelope:

```json
{
  "success": true,
  "data": { ... } // or array for index
}
```

Index endpoint returns paginated collection with `data.data` and `data.meta`.