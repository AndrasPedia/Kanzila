<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('type', 10); // percent | fixed
            $table->unsignedInteger('value');
            $table->unsignedInteger('min_purchase')->default(0);
            $table->unsignedInteger('max_discount')->nullable(); // batas potongan, untuk jenis persen
            $table->unsignedInteger('quota')->nullable(); // null = tanpa batas
            $table->unsignedInteger('used_count')->default(0);
            $table->unsignedSmallInteger('per_user_limit')->nullable(); // null = tanpa batas
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('voucher_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->string('voucher_code', 30)->nullable()->after('voucher_id');
            $table->unsignedInteger('discount_amount')->default(0)->after('total_amount');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('voucher_id');
            $table->dropColumn(['voucher_code', 'discount_amount']);
        });

        Schema::dropIfExists('vouchers');
    }
};
