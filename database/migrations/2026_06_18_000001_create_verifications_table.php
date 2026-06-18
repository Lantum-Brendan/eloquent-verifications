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
                $table->nullableUuidMorphs('reviewer');
            } else {
                $table->id();
                $table->morphs('owner');
                $table->nullableMorphs('verifiable');
                $table->nullableMorphs('reviewer');
            }

            $table->string('purpose')->default('identity');
            $table->string('status')->default('pending');
            $table->string('reference')->nullable();
            $table->string('provider')->nullable();
            $table->text('notes')->nullable();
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
