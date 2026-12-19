<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->string('city_ar');
            $table->string('city_en')->nullable();
            $table->string('address_ar');
            $table->string('address_en')->nullable();
            $table->string('phone')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Seed the initial default Saffiora store location in Aleppo so existing & new orders always have a pickup point.
        DB::table('store_locations')->insert([
            'name_ar' => 'متجر سافيورا — حلب',
            'name_en' => 'Saffiora Store — Aleppo',
            'city_ar' => 'حلب',
            'city_en' => 'Aleppo',
            'address_ar' => 'حلب، سوريا',
            'address_en' => 'Aleppo, Syria',
            'latitude' => 36.2021047,
            'longitude' => 37.1342603,
            'is_default' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('store_location_id')
                ->nullable()
                ->after('delivery_zone_id')
                ->constrained('store_locations')
                ->nullOnDelete();
            $table->foreignId('delivery_driver_id')
                ->nullable()
                ->after('store_location_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('delivery_claimed_at')->nullable()->after('delivery_driver_id');
            $table->timestamp('delivery_approved_at')->nullable()->after('delivery_claimed_at');
            $table->foreignId('delivery_approved_by')
                ->nullable()
                ->after('delivery_approved_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->string('delivery_outcome', 40)->nullable()->after('delivery_approved_by');
            $table->text('delivery_issue_note')->nullable()->after('delivery_outcome');
            $table->timestamp('delivery_issue_reported_at')->nullable()->after('delivery_issue_note');

            $table->index(['delivery_driver_id', 'status']);
            $table->index(['delivery_outcome', 'status']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('fcm_token')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('fcm_token');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['delivery_driver_id', 'status']);
            $table->dropIndex(['delivery_outcome', 'status']);
            $table->dropConstrainedForeignId('delivery_approved_by');
            $table->dropConstrainedForeignId('delivery_driver_id');
            $table->dropConstrainedForeignId('store_location_id');
            $table->dropColumn([
                'delivery_claimed_at',
                'delivery_approved_at',
                'delivery_outcome',
                'delivery_issue_note',
                'delivery_issue_reported_at',
            ]);
        });

        Schema::dropIfExists('store_locations');
    }
};
