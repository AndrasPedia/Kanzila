<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // 'percent' atau 'fixed'; null berarti tanpa diskon.
            $table->string('discount_type', 10)->nullable()->after('price');
            $table->unsignedInteger('discount_value')->nullable()->after('discount_type');
            // Tanggal (WIB), keduanya opsional. Kosong berarti tanpa batas.
            $table->date('discount_starts_on')->nullable()->after('discount_value');
            $table->date('discount_ends_on')->nullable()->after('discount_starts_on');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['discount_type', 'discount_value', 'discount_starts_on', 'discount_ends_on']);
        });
    }
};
