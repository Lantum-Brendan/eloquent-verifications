<?php

namespace Whilesmart\Verifications\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Whilesmart\Verifications\Enums\VerificationStatus;
use Whilesmart\Verifications\Models\Verification;

trait HasVerifications
{
    public function verifications(): MorphMany
    {
        return $this->morphMany(config('verifications.model', Verification::class), 'verifiable');
    }

    public function latestVerification(): MorphOne
    {
        return $this->morphOne(config('verifications.model', Verification::class), 'verifiable')->latestOfMany();
    }

    /**
     * Whether the subject has an approved verification (optionally for a purpose).
     */
    public function isVerified(?string $purpose = null): bool
    {
        return $this->verifications()
            ->where('status', VerificationStatus::Approved->value)
            ->when($purpose, fn ($q) => $q->where('purpose', $purpose))
            ->exists();
    }
}
