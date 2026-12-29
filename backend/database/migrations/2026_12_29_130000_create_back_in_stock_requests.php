<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('back_in_stock_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('contact', 254);
            $table->string('contact_type', 10);
            $table->boolean('is_handled')->default(false)->index();
            $table->timestamps();
            $table->index(['product_id', 'contact', 'created_at']);
        });
    }

    public function down(): void { Schema::dropIfExists('back_in_stock_requests'); }
};
