<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shop customers who make an account. Each store has its own customers:
 * the same phone number can have an account in two shops, with different passwords.
 * Ordering without an account still works.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();

            $table->unique(['store_id', 'phone']);
            $table->unique(['store_id', 'email']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('store_id')->constrained()->nullOnDelete();
        });

        // A logged-in customer's cart follows them to any device
        Schema::table('carts', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->unique()->after('store_id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('carts', fn (Blueprint $table) => $table->dropConstrainedForeignId('customer_id'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('customer_id'));
        Schema::dropIfExists('customers');
    }
};
