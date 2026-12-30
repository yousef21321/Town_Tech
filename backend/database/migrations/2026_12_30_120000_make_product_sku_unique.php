<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('products') || !Schema::hasColumn('products', 'sku')) {
            return;
        }

        // Normalize empty strings to NULL so the unique index allows "no SKU".
        DB::table('products')->where('sku', '')->update(['sku' => null]);

        // Only add unique index if it doesn't already exist
        $indexes = DB::select("SHOW INDEX FROM `products` WHERE Key_name = 'products_sku_unique'");
        if (empty($indexes)) {
            Schema::table('products', function (Blueprint $table) {
                $table->unique('sku', 'products_sku_unique');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('products')) {
            return;
        }
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique('products_sku_unique');
        });
    }
};
