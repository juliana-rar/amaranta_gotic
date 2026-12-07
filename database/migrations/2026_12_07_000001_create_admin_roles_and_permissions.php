<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 100)->unique();
            $table->json('permissions');
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        $now = now();
        $permissionKeys = ['dashboard', 'calendar', 'clients', 'dishes', 'gallery', 'testimonials', 'hours', 'profile', 'content', 'texts', 'users'];
        DB::table('admin_roles')->insert([
            [
                'name' => 'Administrador', 'slug' => 'admin', 'permissions' => json_encode($permissionKeys),
                'is_system' => true, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'name' => 'Camarero', 'slug' => 'camarero', 'permissions' => json_encode(['dashboard', 'calendar', 'clients']),
                'is_system' => true, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'name' => 'Cocina', 'slug' => 'cocina', 'permissions' => json_encode(['dashboard', 'dishes']),
                'is_system' => true, 'created_at' => $now, 'updated_at' => $now,
            ],
        ]);

        $adminRoleId = DB::table('admin_roles')->where('slug', 'admin')->value('id');

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('admin_role_id')->nullable()->after('id')->constrained('admin_roles')->nullOnDelete();
        });

        DB::table('users')->update(['admin_role_id' => $adminRoleId]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['admin_role_id']);
            $table->dropColumn('admin_role_id');
        });

        Schema::dropIfExists('admin_roles');
    }
};
