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
            $table->string('order_number', 32)->nullable()->unique();

            // Customer (guest checkout: details live on the order).
            $table->string('customer_name');
            $table->string('phone', 20)->index();
            $table->string('email')->nullable();
            $table->string('city', 100);
            $table->string('address', 500);
            $table->string('notes', 1000)->nullable();

            // Money in rupees.
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('shipping', 10, 2)->default(0);
            $table->decimal('total', 10, 2);

            $table->string('payment_method', 30);
            $table->string('payment_status', 30)->default('unpaid');
            $table->string('status', 30)->default('pending')->index();

            // Filled in by staff (Phase 4).
            $table->string('courier', 100)->nullable();
            $table->string('tracking_number', 100)->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index('created_at');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();

            // Copied at order time so the order stays correct if the product changes.
            $table->string('product_name');
            $table->string('variant_label', 100)->nullable();
            $table->string('sku', 64)->nullable();
            $table->string('image')->nullable();
            $table->decimal('unit_price', 10, 2);
            $table->decimal('unit_cost', 10, 2)->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
