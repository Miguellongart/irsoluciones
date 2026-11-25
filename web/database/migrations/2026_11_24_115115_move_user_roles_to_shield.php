<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

/**
 * Los roles pasan a manejarse con Filament Shield (spatie/laravel-permission).
 * Los usuarios existentes conservan su rol: «admin» pasa a super_admin y «operador» a operador.
 * Además, un usuario puede quedar vinculado a un prestador (rol técnico) o a un cliente (rol cliente).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('provider_id')->nullable()->after('email')->constrained()->nullOnDelete();
            $table->foreignId('client_id')->nullable()->after('provider_id')->constrained()->nullOnDelete();
        });

        if (Schema::hasColumn('users', 'role')) {
            foreach (DB::table('users')->select('id', 'role')->get() as $user) {
                $role = Role::findOrCreate($user->role === 'operador' ? 'operador' : 'super_admin', 'web');

                DB::table(config('permission.table_names.model_has_roles'))->insertOrIgnore([
                    'role_id' => $role->id,
                    'model_type' => 'App\\Models\\User',
                    'model_id' => $user->id,
                ]);
            }

            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('admin')->after('email');
            $table->dropConstrainedForeignId('client_id');
            $table->dropConstrainedForeignId('provider_id');
        });
    }
};
