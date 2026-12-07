<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            // Business name, unique on the whole platform
            $table->string('name')->unique();
            // rahim → rahim.lavirax.com
            $table->string('subdomain', 63)->unique();
            // Own domain (shop.com); works only after domain_verified_at is set
            $table->string('custom_domain')->nullable()->unique();
            $table->timestamp('domain_verified_at')->nullable();
            // trial | active | past_due | suspended (App\Enums\StoreStatus)
            $table->string('status', 20)->default('trial')->index();
            $table->timestamp('trial_ends_at')->nullable();
            // Shop info: phone, address, delivery charges, social links, theme…
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        // Who works in which store, and as what
        Schema::create('store_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // owner | manager | staff (App\Enums\StoreRole)
            $table->string('role', 20);
            $table->timestamps();
            $table->unique(['store_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_user');
        Schema::dropIfExists('stores');
    }
};
