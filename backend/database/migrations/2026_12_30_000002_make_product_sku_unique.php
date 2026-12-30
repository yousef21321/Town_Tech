<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products') || ! Schema::hasColumn('products', 'sku')) {
            return;
        }

        // Deduplicate any existing non-empty SKU collisions before adding the unique index.
        $duplicates = DB::table('products')
            ->select('sku', DB::raw('COUNT(*) as c'))
            ->whereNotNull('sku')
            ->where('sku', '!=', '')
            ->groupBy('sku')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('sku');

        foreach ($duplicates as $sku) {
            $ids = DB::table('products')->where('sku', $sku)->orderBy('id')->pluck('id')->all();
            array_shift($ids); // keep first
            foreach ($ids as $id) {
                DB::table('products')->where('id', $id)->update(['sku' => $sku.'-'.$id]);
            }
        }

        Schema::table('products', function (Blueprint $table) {
            $table->unique('sku', 'products_sku_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique('products_sku_unique');
        });
    }
};
