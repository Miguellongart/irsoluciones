<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->nullable();
            $table->ulid('public_token')->unique();
            $table->string('status')->default('nuevo')->index();
            $table->string('segment')->default('hogar')->index();
            $table->string('property_type');
            $table->string('locality');
            $table->string('address')->nullable();
            $table->string('urgency');
            $table->date('preferred_date')->nullable();
            $table->string('time_slot')->nullable();
            $table->text('description');
            $table->string('contact_name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('contact_preference')->default('whatsapp');
            $table->timestamp('privacy_accepted_at');
            $table->string('source')->default('web');
            $table->string('cancel_reason')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('provider_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('quoted_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->decimal('quoted_amount', 12, 2)->nullable();
            $table->decimal('final_amount', 12, 2)->nullable();
            $table->decimal('provider_cost', 12, 2)->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_requests');
    }
};
