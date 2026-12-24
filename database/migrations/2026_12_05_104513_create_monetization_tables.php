<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_abonnements', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();
            $table->string('billing_cycle', 24)->default('monthly');
            $table->decimal('price', 10, 2);
            $table->string('currency', 3)->default('USD');
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->string('badge_label')->nullable();
            $table->json('features')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('payment_coupons', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('discount_type', 24)->default('percent');
            $table->decimal('discount_value', 10, 2);
            $table->string('currency', 3)->nullable();
            $table->string('applies_to', 32)->default('all');
            $table->decimal('min_amount', 10, 2)->nullable();
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('user_subscriptions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('plan_abonnement_id')->constrained('plan_abonnements')->cascadeOnDelete();
            $table->foreignUuid('coupon_id')->nullable()->constrained('payment_coupons')->nullOnDelete();
            $table->string('status', 24)->default('pending');
            $table->string('payment_method', 32)->default('mobile_money');
            $table->string('payment_provider', 32)->nullable();
            $table->string('payment_reference')->nullable();
            $table->string('stripe_session_id')->nullable()->index();
            $table->string('phone_number', 32)->nullable();
            $table->decimal('amount', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('invoice_number', 64)->nullable()->unique();
            $table->text('payment_notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::table('formation_registrations', function (Blueprint $table): void {
            $table->foreignUuid('coupon_id')->nullable()->after('currency')->constrained('payment_coupons')->nullOnDelete();
            $table->decimal('discount_amount', 10, 2)->default(0)->after('coupon_id');
            $table->string('payment_method', 32)->nullable()->after('payment_reference');
            $table->string('payment_provider', 32)->nullable()->after('payment_method');
            $table->string('invoice_number', 64)->nullable()->unique()->after('payment_provider');
        });

        Schema::table('formation_module_purchases', function (Blueprint $table): void {
            $table->foreignUuid('coupon_id')->nullable()->after('currency')->constrained('payment_coupons')->nullOnDelete();
            $table->decimal('discount_amount', 10, 2)->default(0)->after('coupon_id');
            $table->string('payment_method', 32)->nullable()->after('payment_reference');
            $table->string('payment_provider', 32)->nullable()->after('payment_method');
            $table->string('invoice_number', 64)->nullable()->unique()->after('payment_provider');
        });
    }

    public function down(): void
    {
        Schema::table('formation_module_purchases', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn(['discount_amount', 'payment_method', 'payment_provider', 'invoice_number']);
        });

        Schema::table('formation_registrations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn(['discount_amount', 'payment_method', 'payment_provider', 'invoice_number']);
        });

        Schema::dropIfExists('user_subscriptions');
        Schema::dropIfExists('payment_coupons');
        Schema::dropIfExists('plan_abonnements');
    }
};
