<?php

namespace Tests\Feature;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Whilesmart\OwnerAccess\Contracts\OwnerAuthorizer;
use Whilesmart\Verifications\Models\Verification;

class VerificationAuthorizationTest extends TestCase
{
    private const OWNER = 'App\\Models\\Workspace';

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(OwnerAuthorizer::class, new class implements OwnerAuthorizer
        {
            public function authorize(?Authenticatable $user, string $ownerType, mixed $ownerId): bool
            {
                return false;
            }

            public function scope(Builder $query, ?Authenticatable $user, string $ownerTypeColumn = 'owner_type', string $ownerIdColumn = 'owner_id'): Builder
            {
                return $query->whereRaw('0 = 1');
            }
        });
    }

    #[Test]
    public function store_is_forbidden_when_authorizer_denies(): void
    {
        $this->postJson('/api/verifications', [
            'owner_type' => self::OWNER,
            'owner_id' => 1,
            'purpose' => 'identity',
        ])->assertForbidden();

        $this->assertDatabaseCount('verifications', 0);
    }

    #[Test]
    public function show_update_destroy_and_transitions_are_forbidden_when_authorizer_denies(): void
    {
        $verification = Verification::create(['owner_type' => self::OWNER, 'owner_id' => 1, 'purpose' => 'identity']);

        $this->getJson("/api/verifications/{$verification->id}")->assertForbidden();
        $this->putJson("/api/verifications/{$verification->id}", ['provider' => 'x'])->assertForbidden();
        $this->postJson("/api/verifications/{$verification->id}/approve")->assertForbidden();
        $this->deleteJson("/api/verifications/{$verification->id}")->assertForbidden();

        $this->assertSame('pending', $verification->fresh()->status->value);
    }

    #[Test]
    public function index_returns_nothing_when_scope_denies(): void
    {
        Verification::create(['owner_type' => self::OWNER, 'owner_id' => 1, 'purpose' => 'identity']);

        $this->getJson('/api/verifications')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 0);
    }
}
