<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('affiliate_profile_id')->nullable()->after('seller_profile_id')->constrained()->nullOnDelete();
            $table->string('referral_code', 20)->nullable()->after('voucher_code');
            $table->unsignedBigInteger('referral_discount')->default(0)->after('discount_amount');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('affiliate_profile_id');
            $table->dropColumn(['referral_code', 'referral_discount']);
        });
    }
};
