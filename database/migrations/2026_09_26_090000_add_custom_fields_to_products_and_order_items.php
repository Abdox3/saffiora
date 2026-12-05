<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('custom_fields')->nullable()->after('sort_order');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->json('custom_fields')->nullable()->after('line_total');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('custom_fields');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('custom_fields');
        });
    }
};
