<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_unlimited_stock')->default(false)->after('is_active');
            $table->decimal('length', 8, 2)->nullable()->after('min_order_qty');
            $table->decimal('width', 8, 2)->nullable()->after('length');
            $table->decimal('height', 8, 2)->nullable()->after('width');
            $table->decimal('weight', 8, 2)->nullable()->after('height');
            $table->json('options')->nullable()->after('custom_fields');
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->string('color')->default('amber');
            $table->timestamps();
        });

        Schema::create('product_tag', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_tag');
        Schema::dropIfExists('tags');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'is_unlimited_stock',
                'length',
                'width',
                'height',
                'weight',
                'options',
            ]);
        });
    }
};
