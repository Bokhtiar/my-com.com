<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Brands (per store, optional on a product) and customer reviews.
 *
 * A review is written by a customer who got the product (a delivered order), one per product.
 * It starts "pending" and shows on the shop once the owner approves it.
 * products.rating_avg / rating_count hold the approved reviews' numbers, so product lists
 * can show "★ 4.5 (23)" without counting reviews for every product (ReviewService keeps them right).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('slug', 120);
            $table->string('logo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['store_id', 'slug']);
        });

        Schema::table('products', function (Blueprint $t) {
            $t->foreignId('brand_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
            $t->decimal('rating_avg', 3, 2)->default(0)->after('variant_stock_review');
            $t->unsignedInteger('rating_count')->default(0)->after('rating_avg');
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);                 // shown on the review; stays if the account goes
            $table->unsignedTinyInteger('rating');       // 1–5
            $table->text('comment')->nullable();
            $table->string('status', 20)->default('pending'); // pending | approved | hidden
            $table->timestamps();

            $table->unique(['product_id', 'customer_id']);
            $table->index(['store_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::table('products', function (Blueprint $t) {
            $t->dropConstrainedForeignId('brand_id');
            $t->dropColumn(['rating_avg', 'rating_count']);
        });
        Schema::dropIfExists('brands');
    }
};
