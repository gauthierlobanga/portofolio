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
        Schema::create('formation_module_purchases', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('formation_module_id')->constrained('formation_modules')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending')->index();
            $table->decimal('amount', total: 10, places: 2);
            $table->char('currency', 3)->default('EUR');
            $table->string('payment_reference', 255);
            $table->timestamp('terms_accepted_at');
            $table->timestamp('approved_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->unique(['formation_module_id', 'user_id']);
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('formation_module_purchases');
    }
};
