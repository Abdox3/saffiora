<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recommendation_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('can_product_id')->constrained('products')->cascadeOnDelete();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            // Bundle discount lever: drives set adoption and simplifies fulfilment.
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['can_product_id', 'is_active']);
        });

        Schema::create('recommendation_set_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recommendation_set_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hospitality_item_product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['recommendation_set_id', 'hospitality_item_product_id'], 'rec_set_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendation_set_items');
        Schema::dropIfExists('recommendation_sets');
    }
};
