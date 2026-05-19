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
            $table->enum('platform', ['shopee', 'tiktok']);
            $table->string('customer_username');
            $table->string('customer_name')->nullable();
            $table->string('customer_phone')->nullable();
            $table->string('product_name');
            $table->integer('quantity')->default(1);
            $table->bigInteger('total_amount');
            $table->string('order_status');
            $table->string('delivery_status')->nullable();
            $table->date('shipped_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->date('ordered_at');
            $table->timestamps();

            $table->index('order_number');
            $table->index('platform');
            $table->index('customer_username');
            $table->index('ordered_at');
            $table->index(['customer_username', 'platform']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
