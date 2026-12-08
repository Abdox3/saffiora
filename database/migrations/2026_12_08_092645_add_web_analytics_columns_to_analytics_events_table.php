<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('analytics_events', function (Blueprint $table) {
            $table->string('visitor_id', 64)->nullable()->after('session_id');
            $table->boolean('is_returning')->default(false)->after('visitor_id');
            $table->string('path', 255)->nullable()->after('is_returning');
            $table->string('referrer_host', 120)->nullable()->after('path');
            $table->string('referrer_url', 500)->nullable()->after('referrer_host');
            $table->string('utm_source', 100)->nullable()->after('referrer_url');
            $table->string('utm_medium', 100)->nullable()->after('utm_source');
            $table->string('utm_campaign', 120)->nullable()->after('utm_medium');
            $table->string('device_type', 20)->nullable()->after('utm_campaign');
            $table->string('target', 255)->nullable()->after('device_type');

            $table->index(['name', 'created_at', 'visitor_id']);
            $table->index(['visitor_id', 'created_at']);
            $table->index(['referrer_host', 'created_at']);
            $table->index(['device_type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('analytics_events', function (Blueprint $table) {
            $table->dropIndex(['name', 'created_at', 'visitor_id']);
            $table->dropIndex(['visitor_id', 'created_at']);
            $table->dropIndex(['referrer_host', 'created_at']);
            $table->dropIndex(['device_type', 'created_at']);

            $table->dropColumn([
                'visitor_id',
                'is_returning',
                'path',
                'referrer_host',
                'referrer_url',
                'utm_source',
                'utm_medium',
                'utm_campaign',
                'device_type',
                'target',
            ]);
        });
    }
};
