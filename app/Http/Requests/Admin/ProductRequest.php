<?php

namespace App\Http\Requests\Admin;

use App\Enums\OfferTag;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Admin\ProductVariantService;
use App\Tenancy\CurrentStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $storeId = app(CurrentStore::class)->id();
        $product = $this->route('product');
        $variants = $this->boolean('has_variants');

        return [
            // Only a category of this store
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('store_id', $storeId)],
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')->where('store_id', $storeId)],
            'name' => ['required', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:20000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            // With variants the stock is on each variant
            'stock' => [Rule::requiredIf(! $variants), 'nullable', 'integer', 'min:0', 'max:1000000'],
            'stock_original' => ['nullable', 'integer', 'min:0'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'offer_tag' => ['nullable', Rule::enum(OfferTag::class)],
            'is_active' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],

            'has_variants' => ['nullable', 'boolean'],
            'options' => [Rule::requiredIf($variants), 'array', 'max:'.ProductVariantService::MAX_OPTIONS],
            'options.*.name' => ['nullable', 'string', 'max:50'],
            'options.*.values' => ['nullable', 'string', 'max:1000'],
            'variants' => ['nullable', 'array'],
            'variants.*.key' => ['required', 'string', 'max:191'],
            'variants.*.stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variants.*.stock_original' => ['nullable', 'integer', 'min:0'],
            'variants.*.price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'variants.*.discount_price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.sku' => ['nullable', 'string', 'max:64'],
            // A picture of this product only
            'variants.*.image_id' => ['nullable', 'integer', Rule::exists('product_images', 'id')->where('product_id', $product?->id ?? 0)],
            'variants.*.is_active' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || ! $this->boolean('has_variants')) {
                return;
            }

            $this->checkVariants($validator);
        }];
    }

    private function checkVariants(Validator $validator): void
    {
        $options = ProductVariantService::parseOptions($this->input('options', []));
        $names = collect($options)->pluck('name')->map(fn ($n) => mb_strtolower($n));

        if (! $options) {
            $validator->errors()->add('options', 'Add at least one option with values, e.g. Size: S, M, L.');

            return;
        }
        if ($names->duplicates()->isNotEmpty()) {
            $validator->errors()->add('options', 'Each option needs its own name.');
        }

        $count = count(ProductVariantService::combinations($options));
        if ($count > ProductVariantService::MAX_VARIANTS) {
            $validator->errors()->add('options', "That makes {$count} variants; at most ".ProductVariantService::MAX_VARIANTS.' are allowed.');
        }

        $productPrice = (float) $this->input('price');
        foreach ($this->input('variants', []) as $i => $row) {
            if (! filled($row['discount_price'] ?? null)) {
                continue;
            }
            $price = filled($row['price'] ?? null) ? (float) $row['price'] : $productPrice;
            if ((float) $row['discount_price'] >= $price) {
                $validator->errors()->add("variants.{$i}.discount_price", 'A variant\'s discount price must be lower than its price.');
            }
        }

        $this->checkSkus($validator);
    }

    /** A SKU is used once in the store */
    private function checkSkus(Validator $validator): void
    {
        $skus = collect($this->input('variants', []))->pluck('sku')->map(fn ($s) => trim((string) $s))->filter();

        if ($skus->map(fn ($s) => mb_strtolower($s))->duplicates()->isNotEmpty()) {
            $validator->errors()->add('variants', 'Two variants have the same SKU.');

            return;
        }

        /** @var Product|null $product */
        $product = $this->route('product');
        $taken = ProductVariant::whereIn('sku', $skus->all())
            ->when($product, fn ($q) => $q->where('product_id', '!=', $product->id))
            ->value('sku');

        if ($taken) {
            $validator->errors()->add('variants', "SKU {$taken} is already used by another product.");
        }
    }

    public function messages(): array
    {
        return [
            'discount_price.lt' => 'Discount price must be lower than the regular price.',
            'stock.required' => 'Enter the quantity in stock.',
            'options.required' => 'Add at least one option with values, e.g. Size: S, M, L.',
            'variants.*.image_id.exists' => 'Pick one of this product\'s pictures.',
            'images.*.image' => 'Each file must be an image.',
            'images.*.max' => 'Each image must be 4 MB or smaller.',
        ];
    }
}
