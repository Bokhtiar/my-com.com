<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Product variants: options (Size: S, M, L / Color: Red, Blue) and one variant row per
 * combination with its own stock and, if set, its own price.
 *
 * A product with has_variants = true keeps its stock on the variants; products.stock is
 * then the sum of the active variants (kept up to date by StockService).
 *
 * order_items gets columns for the snapshot of the variant (name, SKU, regular price), so an
 * order never depends on the variant row; stock_logs keeps the variant name for the same reason.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->boolean('has_variants')->default(false)->after('variants'));

        Schema::create('product_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('product_option_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_option_id')->constrained()->cascadeOnDelete();
            $table->string('value', 50);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->json('options');                   // {"Size": "M", "Color": "Red"}
            $table->string('option_key', 191);         // "size:m|color:red", one per combination
            $table->string('sku', 64)->nullable();
            $table->decimal('price', 10, 2)->nullable();          // null → product price
            $table->decimal('discount_price', 10, 2)->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->foreignId('product_image_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();                     // removed variants that are in orders

            $table->unique(['product_id', 'option_key']);
            $table->index(['store_id', 'sku']);
        });

        Schema::table('stock_logs', function (Blueprint $t) {
            $t->foreignId('variant_id')->nullable()->after('product_id')->constrained('product_variants')->nullOnDelete();
            $t->string('variant_name')->nullable()->after('variant_id');
        });

        Schema::table('order_items', function (Blueprint $t) {
            $t->foreignId('variant_id')->nullable()->after('product_id')->constrained('product_variants')->nullOnDelete();
            $t->string('variant_name')->nullable()->after('variant');
            $t->string('sku', 64)->nullable()->after('variant_name');
            $t->decimal('regular_price', 10, 2)->nullable()->after('sku');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $t) {
            $t->dropConstrainedForeignId('variant_id');
            $t->dropColumn(['variant_name', 'sku', 'regular_price']);
        });
        Schema::table('stock_logs', function (Blueprint $t) {
            $t->dropConstrainedForeignId('variant_id');
            $t->dropColumn('variant_name');
        });
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('product_option_values');
        Schema::dropIfExists('product_options');
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('has_variants'));
    }
};
