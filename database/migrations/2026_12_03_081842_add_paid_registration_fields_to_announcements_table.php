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
        Schema::table('announcements', function (Blueprint $table) {
            $table->boolean('requires_paid_registration')->default(false)->after('event_ends_at');
            $table->decimal('price', 10, 2)->nullable()->after('requires_paid_registration');
            $table->char('currency', 3)->default('EUR')->after('price');
            $table->text('payment_instructions')->nullable()->after('currency');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn([
                'requires_paid_registration',
                'price',
                'currency',
                'payment_instructions',
            ]);
        });
    }
};
