<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliate_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliate_profile_id')->constrained()->cascadeOnDelete();
            // Satu pesanan hanya boleh menghasilkan poin satu kali.
            $table->foreignId('order_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('order_number', 40); // disalin agar riwayat tetap terbaca
            $table->unsignedBigInteger('order_total');
            $table->decimal('rate', 5, 2);
            $table->unsignedBigInteger('points');
            $table->timestamps();

            $table->index(['affiliate_profile_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_points');
    }
};
