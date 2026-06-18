<?php

namespace Whilesmart\Verifications\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class VerificationResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'owner_type' => $this->owner_type,
            'owner_id' => $this->owner_id,
            'verifiable_type' => $this->verifiable_type,
            'verifiable_id' => $this->verifiable_id,
            'purpose' => $this->purpose,
            'status' => $this->status?->value,
            'reference' => $this->reference,
            'provider' => $this->provider,
            'notes' => $this->notes,
            'reviewed_by' => $this->reviewed_by,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'metadata' => $this->metadata,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
