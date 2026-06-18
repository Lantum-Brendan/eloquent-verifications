<?php

namespace Whilesmart\Verifications\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Whilesmart\Verifications\Enums\VerificationStatus;
use Whilesmart\Verifications\Models\Verification;

class VerificationFactory extends Factory
{
    protected $model = Verification::class;

    public function definition(): array
    {
        return [
            'purpose' => 'identity',
            'status' => VerificationStatus::Pending,
            'provider' => null,
            'reference' => null,
            'submitted_at' => now(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => VerificationStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'status' => VerificationStatus::Rejected,
            'reviewed_at' => now(),
        ]);
    }
}
