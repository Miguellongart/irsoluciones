<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->string('company_name')->nullable()->after('contact_name');
            $table->string('contact_role')->nullable()->after('company_name');
            $table->unsignedInteger('properties_count')->nullable()->after('contact_role');
            $table->string('business_need')->nullable()->after('properties_count');
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn(['company_name', 'contact_role', 'properties_count', 'business_need']);
        });
    }
};
