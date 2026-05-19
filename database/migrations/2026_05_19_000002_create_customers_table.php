<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('username');
            $table->enum('platform', ['shopee', 'tiktok']);
            $table->string('name')->nullable();
            $table->string('phone')->nullable();
            $table->enum('tag', ['new', 'repeat', 'vip', 'at_risk', 'lost'])->default('new');
            $table->tinyInteger('rfm_r')->nullable();
            $table->tinyInteger('rfm_f')->nullable();
            $table->tinyInteger('rfm_m')->nullable();
            $table->string('rfm_score')->nullable();
            $table->enum('rfm_segment', ['champion', 'loyal', 'top_spender', 'new', 'repeat', 'at_risk', 'lost'])->nullable();
            $table->boolean('is_top_spender')->default(false);
            $table->integer('total_orders')->default(0);
            $table->bigInteger('total_spend')->default(0);
            $table->date('last_order_at')->nullable();
            $table->string('last_product')->nullable();
            $table->timestamps();

            $table->unique(['username', 'platform']);
            $table->index('phone');
            $table->index('tag');
            $table->index('last_order_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
