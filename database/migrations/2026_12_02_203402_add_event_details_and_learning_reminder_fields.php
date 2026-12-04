<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table): void {
            $table->string('event_type', 40)->nullable()->after('type')->index();
            $table->string('event_format', 24)->nullable()->after('event_type');
            $table->string('event_location')->nullable()->after('event_format');
            $table->timestamp('event_starts_at')->nullable()->after('event_location');
            $table->timestamp('event_ends_at')->nullable()->after('event_starts_at');
            $table->foreignUuid('formation_id')->nullable()->after('event_ends_at')
                ->constrained('formations')
                ->nullOnDelete();
        });

        Schema::table('formation_registrations', function (Blueprint $table): void {
            $table->timestamp('access_expires_at')->nullable()->index();
            $table->timestamp('access_expiry_reminded_at')->nullable();
            $table->timestamp('in_person_session_reminded_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('inactive_learning_reminded_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('inactive_learning_reminded_at');
        });

        Schema::table('formation_registrations', function (Blueprint $table): void {
            $table->dropIndex(['access_expires_at']);
            $table->dropColumn([
                'access_expires_at',
                'access_expiry_reminded_at',
                'in_person_session_reminded_at',
            ]);
        });

        Schema::table('announcements', function (Blueprint $table): void {
            $table->dropForeign(['formation_id']);
            $table->dropIndex(['event_type']);
            $table->dropColumn([
                'event_type',
                'event_format',
                'event_location',
                'event_starts_at',
                'event_ends_at',
                'formation_id',
            ]);
        });
    }
};
