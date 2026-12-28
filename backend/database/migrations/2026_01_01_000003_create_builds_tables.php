<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('builds', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->string('use_case')->default('other'); // gaming | office | design | streaming | other
            $table->string('status')->default('draft'); // draft | published | custom
            $table->decimal('assembly_fee_egp', 10, 2)->default(0);
            $table->decimal('discount_egp', 10, 2)->default(0);
            $table->decimal('total_egp', 10, 2)->default(0);
            $table->boolean('is_featured')->default(false);
            $table->integer('sort_order')->default(0);

            // Customer-assembled builds and quote requests (status = custom)
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name')->nullable();
            $table->string('customer_phone')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('quote_requested')->default(false);
            $table->string('request_status')->nullable(); // new | contacted | converted | closed
            $table->unsignedBigInteger('converted_order_id')->nullable();
            $table->timestamps();

            $table->index(['status', 'is_featured']);
            $table->index('status');
        });

        Schema::create('build_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('build_id')->constrained('builds')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('slot'); // cpu | motherboard | ram | gpu | storage | psu | case | cooler | monitor | keyboard | mouse | other
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price_egp', 10, 2);
            $table->timestamps();

            $table->unique(['build_id', 'slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('build_items');
        Schema::dropIfExists('builds');
    }
};
