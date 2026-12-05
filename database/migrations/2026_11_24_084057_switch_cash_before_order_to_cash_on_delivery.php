<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cash is now collected on delivery (or at the counter on pickup) instead of before the
 * order is prepared, so existing cash orders are relabelled and stop expiring.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('orders')
            ->where('payment_method', 'cash_before_order')
            ->update(['payment_method' => 'cash_on_delivery', 'reservation_expires_at' => null]);
    }

    public function down(): void
    {
        DB::table('orders')
            ->where('payment_method', 'cash_on_delivery')
            ->update(['payment_method' => 'cash_before_order']);
    }
};
