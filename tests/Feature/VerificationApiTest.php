<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Whilesmart\Verifications\Enums\VerificationStatus;
use Whilesmart\Verifications\Events\VerificationApproved;
use Whilesmart\Verifications\Events\VerificationSubmitted;
use Whilesmart\Verifications\Models\Verification;

class VerificationApiTest extends TestCase
{
    private const OWNER = 'App\\Models\\Workspace';

    private const SUBJECT = 'App\\Models\\User';

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'verifiable_type' => self::SUBJECT,
            'verifiable_id' => 1,
            'purpose' => 'identity',
        ], $overrides);
    }

    #[Test]
    public function it_creates_a_verification_request_and_emits_an_event(): void
    {
        Event::fake([VerificationSubmitted::class]);

        $this->postJson('/api/verifications', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.purpose', 'identity')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.verifiable_type', self::SUBJECT);

        $this->assertDatabaseHas('verifications', [
            'owner_id' => 1,
            'verifiable_type' => self::SUBJECT,
            'verifiable_id' => 1,
            'purpose' => 'identity',
            'status' => 'pending',
        ]);

        Event::assertDispatched(VerificationSubmitted::class);
    }

    #[Test]
    public function it_filters_by_verifiable_and_status(): void
    {
        Verification::create($this->payload(['verifiable_id' => 1]));
        Verification::create($this->payload(['verifiable_id' => 2]));

        $this->getJson('/api/verifications?verifiable_type='.urlencode(self::SUBJECT).'&verifiable_id=1')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.verifiable_id', 1);
    }

    #[Test]
    public function it_approves_a_verification_with_reference_and_records_history(): void
    {
        Event::fake([VerificationApproved::class]);

        $verification = Verification::create($this->payload());

        $this->postJson("/api/verifications/{$verification->id}/approve", [
            'reference' => 'CF-123',
            'notes' => 'Looks good',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.reference', 'CF-123');

        $fresh = $verification->fresh();
        $this->assertSame(VerificationStatus::Approved, $fresh->status);
        $this->assertNotNull($fresh->reviewed_at);
        $this->assertNotEmpty($fresh->metadata['history']);

        Event::assertDispatched(VerificationApproved::class);
    }

    #[Test]
    public function the_reviewer_is_polymorphic(): void
    {
        $verification = Verification::create($this->payload());
        $reviewer = Verification::create($this->payload(['verifiable_id' => 99]));

        $verification->transitionTo(VerificationStatus::Approved, $reviewer);

        $fresh = $verification->fresh();
        $this->assertSame($reviewer->getMorphClass(), $fresh->reviewer_type);
        $this->assertEquals($reviewer->getKey(), $fresh->reviewer_id);
        $this->assertTrue($fresh->reviewer->is($reviewer));
    }

    #[Test]
    public function it_rejects_then_resets_a_verification(): void
    {
        $verification = Verification::create($this->payload());

        $this->postJson("/api/verifications/{$verification->id}/reject", ['notes' => 'Blurry'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.notes', 'Blurry');

        $this->postJson("/api/verifications/{$verification->id}/reset")
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');
    }

    #[Test]
    public function it_updates_and_deletes_a_verification(): void
    {
        $verification = Verification::create($this->payload());

        $this->putJson("/api/verifications/{$verification->id}", ['provider' => 'credflare'])
            ->assertOk()
            ->assertJsonPath('data.provider', 'credflare');

        $this->deleteJson("/api/verifications/{$verification->id}")->assertOk();
        $this->assertSoftDeleted('verifications', ['id' => $verification->id]);
    }
}
