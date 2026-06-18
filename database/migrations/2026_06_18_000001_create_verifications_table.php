<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $uuids = (bool) config('verifications.uuids', false);

        Schema::create(config('verifications.table', 'verifications'), function (Blueprint $table) use ($uuids) {
            if ($uuids) {
                $table->uuid('id')->primary();
                $table->uuidMorphs('owner');
                $table->nullableUuidMorphs('verifiable');
            } else {
                $table->id();
                $table->morphs('owner');
                $table->nullableMorphs('verifiable');
            }

            // What is being verified (identity, business, address, payout_account, ...).
            $table->string('purpose')->default('identity');
            $table->string('status')->default('pending');
            // External reference (e.g. a Credflare verification id) and provider name.
            $table->string('reference')->nullable();
            $table->string('provider')->nullable();
            $table->text('notes')->nullable();
            // Who reviewed it (host user id/key, kept host-agnostic as a string).
            $table->string('reviewed_by')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['verifiable_type', 'verifiable_id', 'purpose']);
            $table->index(['purpose', 'status']);
            $table->index('reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('verifications.table', 'verifications'));
    }
};
