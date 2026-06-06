<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->date('order_date')->nullable()->after('daily_number');
        });

        DB::table('orders')
            ->select(['id', 'created_at'])
            ->orderBy('id')
            ->chunkById(100, function ($orders): void {
                foreach ($orders as $order) {
                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update([
                            'order_date' => $order->created_at ? date('Y-m-d', strtotime((string) $order->created_at)) : date('Y-m-d'),
                        ]);
                }
            });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(['order_date', 'daily_number'], 'orders_order_date_daily_number_idx');
            $table->unique(['order_date', 'daily_number'], 'orders_order_date_daily_number_unique');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique('orders_order_date_daily_number_unique');
            $table->dropIndex('orders_order_date_daily_number_idx');
            $table->dropColumn('order_date');
        });
    }
};
