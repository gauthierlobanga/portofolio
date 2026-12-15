<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('type_documents_legaux')) {
            return;
        }

        Schema::create('type_documents_legaux', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 80)->unique();
            $table->string('nom', 180);
            $table->text('description')->nullable();
            $table->string('autorite_emettrice', 180)->nullable();
            $table->boolean('est_obligatoire')->default(false)->index();
            $table->string('forme_juridique', 64)->default('toutes')->index();
            $table->integer('ordre')->default(0)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('type_documents_legaux');
    }
};
