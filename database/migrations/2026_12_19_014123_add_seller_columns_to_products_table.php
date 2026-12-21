<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // null = produk toko (admin). Produk ikut terhapus bila akun penjual dihapus.
            $table->foreignId('seller_profile_id')->nullable()->after('category_id')->constrained()->cascadeOnDelete();
            // Produk yang sudah ada otomatis berstatus disetujui.
            $table->string('approval_status', 10)->default('approved')->after('is_active')->index();
            $table->string('approval_note', 255)->nullable()->after('approval_status');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('seller_profile_id');
            $table->dropColumn(['approval_status', 'approval_note']);
        });
    }
};
