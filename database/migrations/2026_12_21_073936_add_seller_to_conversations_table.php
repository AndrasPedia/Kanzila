<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->foreignId('seller_profile_id')->nullable()->after('user_id')->constrained()->cascadeOnDelete();
            // 0 = percakapan dengan admin, selain itu id toko. Dipakai agar unik per pelanggan dan toko.
            $table->unsignedBigInteger('store_key')->default(0)->after('seller_profile_id');

            $table->unique(['user_id', 'store_key']);
            $table->index(['seller_profile_id', 'last_message_at']);
        });

        // Aturan lama: satu percakapan per pelanggan. Dibuang setelah aturan baru ada,
        // karena kunci asing user_id butuh indeks yang berawalan user_id.
        foreach (Schema::getIndexes('conversations') as $index) {
            if ($index['unique'] && ! $index['primary'] && $index['columns'] === ['user_id']) {
                Schema::table('conversations', function (Blueprint $table) use ($index) {
                    $table->dropUnique($index['name']);
                });
            }
        }
    }

    public function down(): void
    {
        DB::table('conversations')->whereNotNull('seller_profile_id')->delete();

        Schema::table('conversations', function (Blueprint $table) {
            $table->unique('user_id');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'store_key']);
            $table->dropIndex(['seller_profile_id', 'last_message_at']);
            $table->dropConstrainedForeignId('seller_profile_id');
            $table->dropColumn('store_key');
        });
    }
};
