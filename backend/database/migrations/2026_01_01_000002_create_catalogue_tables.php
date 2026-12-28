<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('main_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('image_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('logo_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->string('slug')->unique();
            $table->foreignId('main_category_id')->constrained('main_categories')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('attributes', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('label_ar');
            $table->string('label_en');
            $table->string('data_type')->default('text'); // text | number | enum | bool
            $table->string('unit')->nullable();
            $table->json('options')->nullable();
            $table->timestamps();
        });

        Schema::create('attribute_main_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_id')->constrained('attributes')->cascadeOnDelete();
            $table->foreignId('main_category_id')->constrained('main_categories')->cascadeOnDelete();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_filterable')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['attribute_id', 'main_category_id']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->string('slug')->unique();
            $table->longText('description')->nullable();
            $table->longText('description_en')->nullable();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->foreignId('main_category_id')->constrained('main_categories')->restrictOnDelete();
            $table->foreignId('product_type_id')->nullable()->constrained('product_types')->nullOnDelete();
            $table->decimal('price_egp', 10, 2);
            $table->decimal('build_price_egp', 10, 2)->nullable();
            $table->decimal('price_usd', 10, 2)->nullable();
            $table->decimal('compare_at_price_egp', 10, 2)->nullable();
            $table->string('sku')->nullable()->index();
            $table->integer('stock_quantity')->default(0);
            $table->integer('low_stock_alert')->default(3);
            $table->integer('warranty_months')->nullable();
            $table->string('status')->default('draft'); // draft | published
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->text('search_normalized')->nullable();
            $table->timestamps();

            $table->index(['status', 'is_active']);
            $table->index('price_egp');
            $table->index('main_category_id');
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('path');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('attribute_id')->constrained('attributes')->cascadeOnDelete();
            $table->string('value_text', 500)->nullable();
            $table->decimal('value_number', 14, 2)->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'attribute_id']);
            $table->index(['attribute_id', 'value_text'], 'pav_attr_text_idx');
            $table->index(['attribute_id', 'value_number'], 'pav_attr_number_idx');
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('name');
            $table->string('sku')->nullable();
            $table->decimal('price_delta_egp', 10, 2)->default(0);
            $table->integer('stock_quantity')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('product_attribute_values');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('products');
        Schema::dropIfExists('attribute_main_category');
        Schema::dropIfExists('attributes');
        Schema::dropIfExists('product_types');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('main_categories');
    }
};
