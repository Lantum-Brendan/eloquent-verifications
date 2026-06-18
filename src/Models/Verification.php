<?php

namespace Whilesmart\Verifications\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Whilesmart\Verifications\Database\Factories\VerificationFactory;
use Whilesmart\Verifications\Enums\VerificationStatus;

class Verification extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'status' => VerificationStatus::class,
        'metadata' => 'array',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Verification $verification) {
            if (config('verifications.uuids', false) && empty($verification->{$verification->getKeyName()})) {
                $verification->{$verification->getKeyName()} = (string) Str::orderedUuid();
            }

            if (empty($verification->purpose)) {
                $verification->purpose = config('verifications.default_purpose', 'identity');
            }

            if (empty($verification->status)) {
                $verification->status = VerificationStatus::Pending;
            }

            if (empty($verification->submitted_at)) {
                $verification->submitted_at = now();
            }
        });
    }

    public function getIncrementing(): bool
    {
        return ! (bool) config('verifications.uuids', false);
    }

    public function getKeyType(): string
    {
        return config('verifications.uuids', false) ? 'string' : 'int';
    }

    public function getTable(): string
    {
        return config('verifications.table', 'verifications');
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    public function verifiable(): MorphTo
    {
        return $this->morphTo();
    }

    public function isApproved(): bool
    {
        return $this->status === VerificationStatus::Approved;
    }

    public function isPending(): bool
    {
        return $this->status === VerificationStatus::Pending;
    }

    /**
     * Transition this verification to a new status, recording who reviewed it,
     * when, and appending the change to the metadata history for an audit trail.
     */
    public function transitionTo(VerificationStatus $status, mixed $reviewer = null, ?string $reference = null, ?string $notes = null): static
    {
        $history = $this->metadata['history'] ?? [];
        $history[] = [
            'from' => $this->status?->value,
            'to' => $status->value,
            'by' => $reviewer,
            'at' => now()->toIso8601String(),
            'notes' => $notes,
        ];

        $this->status = $status;
        $this->reviewed_by = $reviewer ?? $this->reviewed_by;
        $this->reviewed_at = now();
        $this->metadata = array_merge($this->metadata ?? [], ['history' => $history]);

        if ($notes !== null) {
            $this->notes = $notes;
        }

        if ($reference !== null) {
            $this->reference = $reference;
        }

        $this->save();

        return $this;
    }

    protected static function newFactory(): VerificationFactory
    {
        return VerificationFactory::new();
    }
}
