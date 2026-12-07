<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lavirax plans. Prices and limits are edited by the super admin
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->decimal('price_monthly', 10, 2);
            // null = unlimited
            $table->unsignedInteger('max_products')->nullable();
            // people besides the owner (managers + staff); null = unlimited
            $table->unsignedInteger('max_staff')->nullable();
            $table->boolean('custom_domain')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // The plan a store paid for, and until when
        Schema::table('stores', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->after('trial_ends_at')->constrained()->nullOnDelete();
            $table->timestamp('plan_ends_at')->nullable()->after('plan_id');
        });

        // What a store owes Lavirax. Paid by bKash/Nagad/bank; the super admin checks and marks it paid
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('number', 30)->unique();
            $table->unsignedTinyInteger('months');
            $table->decimal('amount', 10, 2);
            // unpaid → pending (owner sent payment) → paid, or cancelled (App\Enums\InvoiceStatus)
            $table->string('status', 20)->default('unpaid')->index();
            $table->string('payment_method', 20)->nullable();
            $table->string('transaction_id', 100)->nullable();
            $table->string('sender', 50)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('platform_admins')->nullOnDelete();
            $table->string('admin_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
        Schema::table('stores', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_id');
            $table->dropColumn('plan_ends_at');
        });
        Schema::dropIfExists('plans');
    }
};
