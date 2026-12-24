<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reward_catalog_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('reward_type', 32);
            $table->unsignedInteger('points_cost');
            $table->foreignUuid('formation_id')->nullable()->constrained('formations')->nullOnDelete();
            $table->foreignUuid('formation_module_id')->nullable()->constrained('formation_modules')->nullOnDelete();
            $table->unsignedBigInteger('media_id')->nullable();
            $table->unsignedTinyInteger('discount_percent')->nullable();
            $table->unsignedSmallInteger('subscription_days')->nullable();
            $table->unsignedInteger('stock_limit')->nullable();
            $table->unsignedInteger('redeemed_count')->default(0);
            $table->string('badge_label')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('reward_transactions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->integer('points');
            $table->unsignedInteger('balance_after');
            $table->string('action_type', 48);
            $table->string('idempotency_key', 160)->nullable()->unique();
            $table->nullableUuidMorphs('source');
            $table->string('description');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('reward_redemptions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('reward_catalog_item_id')->constrained('reward_catalog_items')->cascadeOnDelete();
            $table->unsignedInteger('points_spent');
            $table->string('status', 24)->default('fulfilled');
            $table->string('code', 64)->nullable()->unique();
            $table->foreignUuid('granted_coupon_id')->nullable()->constrained('payment_coupons')->nullOnDelete();
            $table->foreignUuid('granted_registration_id')->nullable()->constrained('formation_registrations')->nullOnDelete();
            $table->foreignUuid('granted_module_purchase_id')->nullable()->constrained('formation_module_purchases')->nullOnDelete();
            $table->foreignUuid('granted_subscription_id')->nullable()->constrained('user_subscriptions')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_redemptions');
        Schema::dropIfExists('reward_transactions');
        Schema::dropIfExists('reward_catalog_items');
    }
};
