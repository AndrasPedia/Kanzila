<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Terisi saat pesanan toko penjual Selesai; kosong berarti belum/tidak ada komisi.
            $table->decimal('commission_rate', 5, 2)->nullable()->after('discount_amount');
            $table->unsignedBigInteger('commission_amount')->nullable()->after('commission_rate');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['commission_rate', 'commission_amount']);
        });
    }
};
