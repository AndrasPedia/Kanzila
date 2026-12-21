<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('store_name', 60)->unique();
            $table->string('slug', 80)->unique();
            $table->text('description');
            $table->string('phone', 20);
            $table->string('status', 12)->default('pending')->index();
            $table->string('status_note', 255)->nullable(); // alasan ditolak atau ditangguhkan
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_profiles');
    }
};
