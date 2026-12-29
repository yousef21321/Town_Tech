<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->json('permissions')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('role')->constrained('roles')->nullOnDelete();
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->timestamp('password_changed_at')->nullable()->after('last_login_at');
        });

        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['target_user_id', 'created_at']);
            $table->index(['actor_id', 'created_at']);
        });

        // Seed default roles and map existing users.
        $now = now();
        $allPermissions = [
            'products.view', 'products.edit',
            'orders.view', 'orders.edit',
            'builds.manage',
            'coupons.manage',
            'users.manage',
            'roles.manage',
            'settings.manage',
            'shipping.manage',
            'categories.manage',
            'brands.manage',
            'attributes.manage',
            'platforms.manage',
        ];

        $superAdminId = DB::table('roles')->insertGetId([
            'name' => 'مدير عام',
            'slug' => 'super_admin',
            'permissions' => json_encode($allPermissions, JSON_UNESCAPED_UNICODE),
            'is_system' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $adminId = DB::table('roles')->insertGetId([
            'name' => 'مدير',
            'slug' => 'admin',
            'permissions' => json_encode($allPermissions, JSON_UNESCAPED_UNICODE),
            'is_system' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('users')->where('role', 'admin')->update(['role_id' => $superAdminId]);
        // Customers keep role_id null (no admin access).
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_audit_logs');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn(['last_login_at', 'password_changed_at']);
        });
        Schema::dropIfExists('roles');
    }
};
