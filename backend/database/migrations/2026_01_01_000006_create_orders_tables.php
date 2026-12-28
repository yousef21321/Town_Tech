<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('governorate');
            $table->text('address');
            $table->text('notes')->nullable();
            $table->decimal('subtotal_egp', 10, 2);
            $table->decimal('shipping_egp', 10, 2)->default(0);
            $table->decimal('total_egp', 10, 2);
            $table->string('status')->default('pending'); // pending | confirmed | preparing | shipped | delivered | cancelled
            $table->string('payment_method')->default('cash_on_delivery'); // cash_on_delivery | paymob
            $table->string('payment_status')->default('pending');
            $table->boolean('shipping_pending')->default(false);
            $table->string('cancelled_reason')->nullable();
            $table->uuid('access_token')->nullable()->index();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('governorate');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('item_type'); // product | build
            $table->unsignedBigInteger('item_id')->nullable();
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->string('name_snapshot');
            $table->decimal('unit_price_egp', 10, 2);
            $table->integer('quantity')->default(1);
            $table->json('parts_snapshot')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
