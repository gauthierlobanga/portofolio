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
        Schema::table('testimonials', function (Blueprint $table) {
            $table->string('type')->nullable()->after('role');
        });

        $typesByTestimonial = [
            ['name' => 'Marie Dupont', 'company' => 'TechStart RDC', 'type' => 'E-commerce'],
            ['name' => 'Jean-Pierre Mutombo', 'company' => 'Agence Innovate', 'type' => 'Refonte de site'],
            ['name' => 'Sophie Kimba', 'company' => 'Kimba Design Studio', 'type' => 'Dashboard'],
            ['name' => 'Patrick Luzolo', 'company' => 'FinTech Congo', 'type' => 'Microfinance'],
            ['name' => 'Amina Bongo', 'company' => 'AfroMedia Group', 'type' => 'SEO et performance'],
            ['name' => 'Christophe Mankenda', 'company' => 'LogiTech Africa', 'type' => 'Intégration d’API'],
        ];

        foreach ($typesByTestimonial as $testimonial) {
            DB::table('testimonials')
                ->where('name', $testimonial['name'])
                ->where('company', $testimonial['company'])
                ->whereNull('type')
                ->update(['type' => $testimonial['type']]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
