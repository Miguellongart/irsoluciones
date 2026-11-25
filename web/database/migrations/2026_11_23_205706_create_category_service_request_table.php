<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Consultas generales por rubro: el cliente no encontró su servicio exacto
     * y pide «otro trabajo» de una categoría.
     */
    public function up(): void
    {
        Schema::create('category_service_request', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->unique(['service_request_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_service_request');
    }
};
