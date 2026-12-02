<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Shoppers, one row per mobile number (they check out as guests).
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 20)->unique();
            $table->string('email')->nullable();
            $table->string('city')->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_blocked')->default(false);
            $table->string('blocked_reason')->nullable();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('order_number')->constrained()->nullOnDelete();
            $table->string('source', 20)->default('website')->after('payment_status');
            $table->foreignId('created_by')->nullable()->after('source')->constrained('users')->nullOnDelete();
            $table->timestamp('returned_at')->nullable()->after('cancelled_at');
        });

        // What happened to an order and who did it.
        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // Link orders placed before this change to a customer.
        DB::table('orders')->orderBy('id')->get()->each(function ($order) {
            $customerId = DB::table('customers')->where('phone', $order->phone)->value('id')
                ?? DB::table('customers')->insertGetId([
                    'name' => $order->customer_name,
                    'phone' => $order->phone,
                    'email' => $order->email,
                    'city' => $order->city,
                    'address' => $order->address,
                    'created_at' => $order->created_at,
                    'updated_at' => $order->created_at,
                ]);

            DB::table('orders')->where('id', $order->id)->update(['customer_id' => $customerId]);
            DB::table('order_events')->insert([
                'order_id' => $order->id,
                'type' => 'created',
                'to_status' => $order->status,
                'note' => 'Order placed on the website',
                'created_at' => $order->created_at,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_events');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['source', 'returned_at']);
        });

        Schema::dropIfExists('customers');
    }
};
