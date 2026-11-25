<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('providers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('business_name')->nullable();
            $table->string('cuit', 13)->nullable();
            $table->string('phone');
            $table->string('email')->nullable();
            $table->text('coverage_zones')->nullable();
            $table->json('verification_checks')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('category_provider', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained()->cascadeOnDelete();
            $table->unique(['category_id', 'provider_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_provider');
        Schema::dropIfExists('providers');
    }
};
