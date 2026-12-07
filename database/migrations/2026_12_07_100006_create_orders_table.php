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
            $table->string('order_number', 30)->unique();
            $table->string('customer_name');
            $table->string('phone', 20)->index();
            $table->text('address');
            $table->string('city', 100);
            // inside_dhaka | outside_dhaka (App\Enums\DeliveryZone)
            $table->string('delivery_zone', 20);
            $table->text('note')->nullable();
            $table->decimal('subtotal', 10, 2);
            $table->decimal('delivery_charge', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->string('payment_method', 20)->default('cod');
            $table->string('payment_status', 20)->default('unpaid');
            // pending | confirmed | shipped | delivered | cancelled (App\Enums\OrderStatus)
            $table->string('status', 20)->default('pending')->index();
            // Set when stock was taken out for this order, so it is never deducted twice
            $table->timestamp('stock_deducted_at')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
