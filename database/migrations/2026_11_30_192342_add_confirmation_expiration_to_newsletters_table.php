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
        Schema::table('newsletters', function (Blueprint $table): void {
            $table->timestamp('confirmation_sent_at')->nullable()->after('token_confirmation');
            $table->timestamp('confirmation_expires_at')->nullable()->after('confirmation_sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('newsletters', function (Blueprint $table): void {
            $table->dropColumn(['confirmation_sent_at', 'confirmation_expires_at']);
        });
    }
};
