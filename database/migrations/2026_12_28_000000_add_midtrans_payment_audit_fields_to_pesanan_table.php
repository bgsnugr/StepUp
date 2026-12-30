<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->timestamp('paid_at')->nullable();
            $table->string('midtrans_payment_type', 50)->nullable();
            $table->timestamp('midtrans_last_checked_at')->nullable();
            $table->string('midtrans_last_check_status', 50)->nullable();
            $table->text('midtrans_last_check_message')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn([
                'paid_at',
                'midtrans_payment_type',
                'midtrans_last_checked_at',
                'midtrans_last_check_status',
                'midtrans_last_check_message',
            ]);
        });
    }
};
