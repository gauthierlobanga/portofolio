<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_releases', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('version', 40);
            $table->string('stage', 20)->default('beta')->index();
            $table->string('title', 180);
            $table->text('summary');
            $table->json('audiences');
            $table->unsignedTinyInteger('rollout_percent')->default(100);
            $table->string('action_url', 2048)->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['published_at', 'expires_at']);
        });

        Schema::create('learning_release_steps', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('learning_release_id')->constrained('learning_releases')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('target', 120)->nullable();
            $table->string('route_path', 2048)->nullable();
            $table->string('title', 180);
            $table->text('body');
            $table->timestamps();
            $table->unique(['learning_release_id', 'position']);
        });

        Schema::create('learning_release_user_states', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('learning_release_id')->constrained('learning_releases')->cascadeOnDelete();
            $table->string('status', 20)->default('new');
            $table->unsignedSmallInteger('current_step')->default(0);
            $table->unsignedTinyInteger('snoozes')->default(0);
            $table->string('feedback', 40)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'learning_release_id']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_release_user_states');
        Schema::dropIfExists('learning_release_steps');
        Schema::dropIfExists('learning_releases');
    }
};
