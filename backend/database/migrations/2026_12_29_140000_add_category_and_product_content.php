<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('main_categories', function (Blueprint $table) {
            $table->text('intro_ar')->nullable();
            $table->text('intro_en')->nullable();
            $table->json('faq_json')->nullable();
        });
        Schema::table('products', function (Blueprint $table) {
            $table->text('why_ar')->nullable();
            $table->text('why_en')->nullable();
            $table->json('gaming_estimates')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['why_ar', 'why_en', 'gaming_estimates']));
        Schema::table('main_categories', fn (Blueprint $table) => $table->dropColumn(['intro_ar', 'intro_en', 'faq_json']));
    }
};
