<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            // Sinónimos separados por coma: "canilla, grifo, pérdida"
            $table->text('keywords')->nullable();
            // Texto normalizado (minúsculas, sin tildes) para búsqueda en cualquier motor de BD
            $table->text('search_text')->nullable();
            // Advertencia para situaciones de riesgo (gas, electricidad, altura...)
            $table->text('risk_warning')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
