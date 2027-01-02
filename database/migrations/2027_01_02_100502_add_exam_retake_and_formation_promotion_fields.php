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
        Schema::table('formations', function (Blueprint $table): void {
            $table->decimal('promotional_price', 12, 2)->nullable();
            $table->timestamp('promotion_starts_at')->nullable();
            $table->timestamp('promotion_ends_at')->nullable();
        });

        Schema::table('assessments', function (Blueprint $table): void {
            $table->decimal('retake_price', 12, 2)->nullable();
            $table->string('retake_currency', 8)->default('USD');
        });

        Schema::create('exam_retake_purchases', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('coupon_id')->nullable()->constrained('payment_coupons')->nullOnDelete();
            $table->foreignUuid('attempt_id')->nullable()->unique()->constrained('user_assessment_attempts')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->string('currency', 8);
            $table->string('status', 20)->default('pending');
            $table->string('stripe_session_id')->nullable()->unique();
            $table->text('stripe_checkout_url')->nullable();
            $table->string('payment_method', 32)->nullable();
            $table->string('payment_reference', 120)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'assessment_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_retake_purchases');
        Schema::table('assessments', function (Blueprint $table): void {
            $table->dropColumn(['retake_price', 'retake_currency']);
        });
        Schema::table('formations', function (Blueprint $table): void {
            $table->dropColumn(['promotional_price', 'promotion_starts_at', 'promotion_ends_at']);
        });
    }
};
