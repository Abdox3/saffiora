<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('brand')->nullable()->after('name_en')->index();
            $table->string('gender')->nullable()->after('brand')->index();
            $table->string('concentration')->nullable()->after('gender');
            // {top: {ar, en}, heart: {ar, en}, base: {ar, en}} — each a comma-separated list.
            $table->json('notes')->nullable()->after('concentration');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['brand']);
            $table->dropIndex(['gender']);
            $table->dropColumn(['brand', 'gender', 'concentration', 'notes']);
        });
    }
};
