<?php

use App\Support\Phone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->unique();
            $table->string('email')->nullable();
            $table->string('company_name')->nullable();
            $table->string('segment')->default('hogar')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('service_requests', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->after('public_token')->constrained()->nullOnDelete();
        });

        // Vincula las solicitudes existentes con su cliente (por teléfono).
        DB::table('service_requests')->orderBy('id')->get()->each(function (object $request): void {
            $phone = Phone::normalize($request->phone) ?? $request->phone;
            $clientId = DB::table('clients')->where('phone', $phone)->value('id')
                ?? DB::table('clients')->insertGetId([
                    'name' => $request->contact_name,
                    'phone' => $phone,
                    'email' => $request->email,
                    'company_name' => $request->company_name ?? null,
                    'segment' => $request->segment,
                    'created_at' => $request->created_at,
                    'updated_at' => now(),
                ]);

            DB::table('service_requests')->where('id', $request->id)->update(['client_id' => $clientId, 'phone' => $phone]);
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_id');
        });

        Schema::dropIfExists('clients');
    }
};
