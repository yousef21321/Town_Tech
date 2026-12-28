<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'platform')) {
            Schema::table('products', function (Blueprint $table) {
                $table->enum('platform', ['amd', 'intel', 'shared'])->default('shared')->after('product_type_id')->index();
            });
        }

        if (!Schema::hasColumn('builds', 'platform')) {
            Schema::table('builds', function (Blueprint $table) {
                $table->enum('platform', ['amd', 'intel'])->nullable()->after('description')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('builds', 'platform')) {
            Schema::table('builds', function (Blueprint $table) {
                $table->dropIndex(['platform']);
                $table->dropColumn('platform');
            });
        }

        if (Schema::hasColumn('products', 'platform')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex(['platform']);
                $table->dropColumn('platform');
            });
        }
    }
};
