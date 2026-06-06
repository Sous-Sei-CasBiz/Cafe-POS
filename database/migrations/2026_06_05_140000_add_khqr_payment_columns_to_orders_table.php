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
            $table->string('payment_status')->default('paid')->after('payment_method');
            $table->longText('khqr_payload')->nullable()->after('order_date');
            $table->string('khqr_currency', 3)->nullable()->after('khqr_payload');
            $table->decimal('khqr_amount', 10, 2)->nullable()->after('khqr_currency');
            $table->string('khqr_reference')->nullable()->after('khqr_amount');
            $table->timestamp('khqr_paid_at')->nullable()->after('khqr_reference');
        });

        DB::table('orders')
            ->whereNull('payment_status')
            ->update(['payment_status' => 'paid']);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'payment_status',
                'khqr_payload',
                'khqr_currency',
                'khqr_amount',
                'khqr_reference',
                'khqr_paid_at',
            ]);
        });
    }
};
