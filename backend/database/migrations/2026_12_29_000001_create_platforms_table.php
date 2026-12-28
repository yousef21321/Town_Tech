<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('platforms')) {
            Schema::create('platforms', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('name_en')->nullable();
                $table->string('slug')->unique();
                $table->json('sockets')->nullable(); // ["AM4","AM5"]
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        // Seed from existing config if table is empty.
        if (Schema::hasTable('platforms') && DB::table('platforms')->count() === 0) {
            $now = now();
            $defaults = [
                ['name' => 'AMD (Ryzen)', 'name_en' => 'AMD (Ryzen)', 'slug' => 'amd', 'sockets' => json_encode(['AM4', 'AM5']), 'is_active' => true, 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Intel', 'name_en' => 'Intel', 'slug' => 'intel', 'sockets' => json_encode(['LGA1200', 'LGA1700', 'LGA1851']), 'is_active' => true, 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ];
            DB::table('platforms')->insert($defaults);
        }

        // Relax enum columns so new platforms can be stored.
        if (Schema::hasColumn('products', 'platform')) {
            DB::statement("ALTER TABLE products MODIFY platform VARCHAR(50) NOT NULL DEFAULT 'shared'");
        }
        if (Schema::hasColumn('builds', 'platform')) {
            DB::statement("ALTER TABLE builds MODIFY platform VARCHAR(50) NULL");
        }
    }

    public function down(): void
    {
        // Convert back best-effort (may fail if custom platforms exist).
        if (Schema::hasColumn('products', 'platform')) {
            DB::statement("UPDATE products SET platform = 'shared' WHERE platform NOT IN ('amd','intel','shared')");
            DB::statement("ALTER TABLE products MODIFY platform ENUM('amd','intel','shared') NOT NULL DEFAULT 'shared'");
        }
        if (Schema::hasColumn('builds', 'platform')) {
            DB::statement("UPDATE builds SET platform = NULL WHERE platform NOT IN ('amd','intel')");
            DB::statement("ALTER TABLE builds MODIFY platform ENUM('amd','intel') NULL");
        }
        Schema::dropIfExists('platforms');
    }
};
