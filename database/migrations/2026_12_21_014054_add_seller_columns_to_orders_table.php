<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // null = pesanan toko (admin). Bila akun penjual dihapus, riwayat pesanan tetap ada.
            $table->foreignId('seller_profile_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            // Pengikat pesanan yang lahir dari satu checkout.
            $table->string('checkout_ref', 36)->nullable()->after('order_number')->index();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('seller_profile_id');
            $table->dropIndex(['checkout_ref']);
            $table->dropColumn('checkout_ref');
        });
    }
};
