<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('formation_question_reply_votes')) {
            if (DB::table('formation_question_reply_votes')->exists()) {
                throw new RuntimeException('La table de votes existe déjà et contient des données.');
            }

            Schema::dropIfExists('formation_question_reply_votes');
        }

        Schema::create('formation_question_reply_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('formation_question_reply_id')
                ->constrained(table: 'formation_question_replies', indexName: 'fqr_votes_reply_fk')
                ->cascadeOnDelete();
            $table->foreignUuid('user_id')
                ->constrained(table: 'users', indexName: 'fqr_votes_user_fk')
                ->cascadeOnDelete();
            $table->unique(['formation_question_reply_id', 'user_id'], 'fqr_votes_reply_user_unique');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('formation_question_reply_votes');
    }
};
