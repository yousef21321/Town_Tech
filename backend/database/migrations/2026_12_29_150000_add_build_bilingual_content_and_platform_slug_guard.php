<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('builds')) {
            Schema::table('builds', function (Blueprint $table) {
                if (! Schema::hasColumn('builds', 'name_en')) $table->string('name_en')->nullable();
                if (! Schema::hasColumn('builds', 'description_en')) $table->text('description_en')->nullable();
            });
        }

        if (Schema::hasTable('platforms')) {
            $indexes = DB::select('SHOW INDEX FROM platforms WHERE Column_name = ?', ['slug']);
            $hasUniqueSlug = collect($indexes)->contains(fn ($index) => (int) $index->Non_unique === 0);
            if (! $hasUniqueSlug) Schema::table('platforms', fn (Blueprint $table) => $table->unique('slug'));
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('builds')) {
            Schema::table('builds', function (Blueprint $table) {
                if (Schema::hasColumn('builds', 'name_en')) $table->dropColumn('name_en');
                if (Schema::hasColumn('builds', 'description_en')) $table->dropColumn('description_en');
            });
        }
        // Keep a unique slug index on rollback; earlier platform schema also requires it.
    }
};
