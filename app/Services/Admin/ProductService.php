<?php

namespace App\Services\Admin;

use App\Enums\StockLogType;
use App\Exceptions\ServiceException;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Services\ImageService;
use App\Services\SlugService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ProductService
{
    public function __construct(
        private ImageService $images,
        private PlanLimitService $limits,
        private SlugService $slugs,
        private StockService $stock,
        private ProductVariantService $variants,
    ) {}

    /**
     * @param  array{q?: string, category?: int|string, tag?: string, status?: string}  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return Product::query()
            ->with(['category:id,name', 'mainImage'])
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->when($filters['category'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filters['tag'] ?? null, fn ($q, $tag) => $tag === 'none' ? $q->whereNull('offer_tag') : $q->where('offer_tag', $tag))
            ->when(($filters['status'] ?? null) === 'active', fn ($q) => $q->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($q) => $q->where('is_active', false))
            ->latest()
            ->paginate(15)
            ->withQueryString();
    }

    public function create(array $data, User $admin): Product
    {
        $this->limits->ensureCanAddProduct();

        return DB::transaction(function () use ($data, $admin) {
            $product = Product::create([
                ...$this->fields($data),
                'slug' => $this->slugs->unique(Product::class, $data['name']),
                'stock' => 0,
            ]);

            $this->addImages($product, $data['images'] ?? []);

            if ($this->wantsVariants($data)) {
                $this->variants->save($product, ProductVariantService::parseOptions($data['options']), $data['variants'] ?? [], $admin);
            } else {
                // Opening stock goes through StockService so it shows in the stock log
                $this->stock->adjust($product, (int) $data['stock'], StockLogType::Add, 'Opening stock', $admin);
            }

            return $product;
        });
    }

    public function update(Product $product, array $data, User $admin): Product
    {
        return DB::transaction(function () use ($product, $data, $admin) {
            $attributes = $this->fields($data);

            if ($product->name !== $data['name']) {
                $attributes['slug'] = $this->slugs->unique(Product::class, $data['name'], $product->id);
            }

            $product->update($attributes);
            $this->addImages($product, $data['images'] ?? []);

            if ($this->wantsVariants($data)) {
                $this->variants->save($product, ProductVariantService::parseOptions($data['options']), $data['variants'] ?? [], $admin);

                return $product;
            }

            // Variants turned off: the product starts again from 0, the form's number is added
            $original = $product->has_variants ? 0 : (int) ($data['stock_original'] ?? $product->stock);
            if ($product->has_variants) {
                $this->variants->turnOff($product, $admin);
            }

            // Only the amount the admin changed in the form is applied, so orders placed
            // while the form was open are not undone ("stock_original" = value shown in the form)
            $change = (int) $data['stock'] - $original;
            if ($change !== 0) {
                $type = $change > 0 ? StockLogType::Add : StockLogType::Remove;
                $this->stock->adjust($product, $change, $type, 'Edited from product form', $admin);
            }

            return $product;
        });
    }

    public function delete(Product $product): void
    {
        $paths = $product->images()->pluck('path');

        $product->delete();

        $paths->each(fn ($path) => $this->images->delete($path));
    }

    public function deleteImage(ProductImage $image): void
    {
        $this->images->delete($image->path);
        $image->delete();
    }

    /** Make this image the main (first) one, keep the rest in their current order */
    public function makeMainImage(ProductImage $image): void
    {
        $ordered = $image->product->images()->get()
            ->sortBy(fn (ProductImage $img) => $img->is($image) ? -1 : $img->sort_order)
            ->values();

        DB::transaction(fn () => $ordered->each(
            fn (ProductImage $img, int $i) => $img->update(['sort_order' => $i])
        ));
    }

    private function addImages(Product $product, array $files): void
    {
        if (empty($files)) {
            return;
        }

        if ($product->images()->count() + count($files) > 8) {
            throw new ServiceException('A product can have at most 8 images.');
        }

        $next = (int) $product->images()->max('sort_order') + 1;

        foreach ($files as $file) {
            $product->images()->create([
                'path' => $this->images->store($file, 'products'),
                'sort_order' => $next++,
            ]);
        }
    }

    private function wantsVariants(array $data): bool
    {
        return (bool) ($data['has_variants'] ?? false);
    }

    /** Old size/color lists ("variants" column) are left as they are; variants replace them */
    private function fields(array $data): array
    {
        return [
            'category_id' => $data['category_id'],
            'brand_id' => $data['brand_id'] ?? null,
            'name' => $data['name'],
            'short_description' => $data['short_description'] ?? null,
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'discount_price' => filled($data['discount_price'] ?? null) ? $data['discount_price'] : null,
            'low_stock_threshold' => $data['low_stock_threshold'],
            'offer_tag' => $data['offer_tag'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];
    }
}
