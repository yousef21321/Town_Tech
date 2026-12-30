<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('builds')
            ->where('status', 'custom')
            ->whereNull('request_status')
            ->update(['request_status' => 'new']);
    }

    public function down(): void
    {
        // No-op: null was ambiguous and rendered as "new" in the admin UI.
    }
};
