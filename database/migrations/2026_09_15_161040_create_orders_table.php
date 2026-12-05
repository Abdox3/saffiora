<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('customer_alt_phone')->nullable();
            $table->foreignId('delivery_zone_id')->nullable()->constrained()->nullOnDelete();
            $table->string('address_line');
            $table->text('notes')->nullable();

            $table->string('status')->default('pending_payment');
            $table->string('payment_method'); // cash_before_order | sham_cash
            $table->string('payment_status')->default('pending');
            $table->string('payment_reference')->nullable();
            $table->timestamp('payment_verified_at')->nullable();
            $table->foreignId('payment_verified_by')->nullable()->constrained('users')->nullOnDelete();

            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_total', 12, 2)->default(0);
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);

            $table->string('locale', 5)->default('ar');
            $table->string('channel')->default('web'); // web | app
            $table->string('session_id')->nullable();

            // Stock is reserved at placement; the reservation expires if payment is not verified.
            $table->timestamp('stock_reserved_at')->nullable();
            $table->timestamp('reservation_expires_at')->nullable();
            $table->timestamp('stock_committed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['payment_status', 'reservation_expires_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('linked_can_order_item_id')->nullable()->constrained('order_items')->cascadeOnDelete();
            $table->foreignId('recommendation_set_id')->nullable()->constrained()->nullOnDelete();
            // How this can was filled: set_accepted | set_customized | custom (null for item rows)
            $table->string('selection_source')->nullable();
            $table->string('product_type');
            $table->string('product_name_ar');
            $table->string('product_name_en')->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            // Cost at the moment of sale, so margin does not drift when costs change later.
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('line_total', 12, 2);
            $table->timestamps();

            $table->index(['order_id', 'linked_can_order_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
