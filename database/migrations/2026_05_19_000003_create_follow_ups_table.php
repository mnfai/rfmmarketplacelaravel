<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->enum('contact_status', [
                'belum_dihubungi',
                'sudah_dihubungi',
                'menunggu_balasan',
                'terkontak',
                'tidak_responsif',
            ])->default('belum_dihubungi');
            $table->enum('segment', ['champion', 'loyal', 'top_spender', 'at_risk', 'lost'])->nullable();
            $table->date('last_segment_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('customer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_ups');
    }
};
