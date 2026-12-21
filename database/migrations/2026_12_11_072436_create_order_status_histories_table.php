<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('note')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['order_id', 'id']);
        });

        $notes = [
            'processing' => 'Pesanan dikonfirmasi dan sedang diproses',
            'shipped' => 'Pesanan dikirim',
            'completed' => 'Pesanan selesai',
            'cancelled' => 'Pesanan dibatalkan',
        ];

        // Pesanan yang sudah ada diberi catatan awal agar timeline tidak kosong.
        DB::table('orders')->orderBy('id')->chunkById(200, function ($orders) use ($notes) {
            $rows = [];

            foreach ($orders as $order) {
                $rows[] = [
                    'order_id' => $order->id,
                    'status' => 'pending',
                    'note' => 'Pesanan dibuat',
                    'created_at' => $order->created_at ?? now(),
                ];

                if ($order->status !== 'pending') {
                    $rows[] = [
                        'order_id' => $order->id,
                        'status' => $order->status,
                        'note' => $notes[$order->status] ?? null,
                        'created_at' => $order->updated_at ?? now(),
                    ];
                }
            }

            if ($rows !== []) {
                DB::table('order_status_histories')->insert($rows);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
    }
};
