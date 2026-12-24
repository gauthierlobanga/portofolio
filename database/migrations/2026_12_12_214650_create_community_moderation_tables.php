<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_moderation_rules', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 140);
            $table->text('description');
            $table->string('trigger_type', 32);
            $table->json('trigger_terms')->nullable();
            $table->string('applies_to', 16)->default('all');
            $table->unsignedTinyInteger('threshold')->default(1);
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('community_moderation_alerts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('community_moderation_rule_id')
                ->nullable()
                ->constrained('community_moderation_rules')
                ->nullOnDelete();
            $table->uuidMorphs('content');
            $table->foreignUuid('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('matched_term', 180)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('moderated_at')->nullable();
            $table->string('resolution_note', 1000)->nullable();
            $table->timestamps();

            $table->unique(
                ['community_moderation_rule_id', 'content_type', 'content_id'],
                'community_moderation_alert_rule_content_unique',
            );
            $table->index(['status', 'created_at'], 'community_moderation_alert_status_created_index');
        });

        $now = now();

        DB::table('community_moderation_rules')->insert([
            [
                'id' => (string) Str::uuid(),
                'name' => 'Liens multiples non contextualisés',
                'description' => 'Ajoutez un contexte utile à vos liens et évitez les publications qui en accumulent plusieurs sans explication.',
                'trigger_type' => 'excessive_links',
                'trigger_terms' => json_encode([], JSON_THROW_ON_ERROR),
                'applies_to' => 'all',
                'threshold' => 3,
                'is_active' => true,
                'is_system' => true,
                'created_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => (string) Str::uuid(),
                'name' => 'Protection des coordonnées personnelles',
                'description' => 'Ne publiez pas les coordonnées privées d’une personne sans son accord explicite.',
                'trigger_type' => 'personal_data',
                'trigger_terms' => json_encode([], JSON_THROW_ON_ERROR),
                'applies_to' => 'all',
                'threshold' => 1,
                'is_active' => true,
                'is_system' => true,
                'created_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('community_moderation_alerts');
        Schema::dropIfExists('community_moderation_rules');
    }
};
