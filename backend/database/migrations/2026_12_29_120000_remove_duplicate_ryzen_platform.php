<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platforms')) {
            return;
        }

        $duplicate = DB::table('platforms')->whereRaw('LOWER(slug) = ?', ['ryzen'])->first();
        if (! $duplicate) {
            return;
        }

        DB::transaction(function () use ($duplicate) {
            DB::table('products')->where('platform', 'ryzen')->update(['platform' => 'amd']);
            DB::table('builds')->where('platform', 'ryzen')->update(['platform' => 'amd']);
            DB::table('platforms')->where('id', $duplicate->id)->delete();
        });
    }

    public function down(): void
    {
        // The duplicate row was redundant; its references have been safely merged into AMD.
    }
};
