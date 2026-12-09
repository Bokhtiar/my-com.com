<?php

namespace App\Services\Admin;

use App\Models\Brand;
use App\Services\ImageService;
use App\Services\SlugService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class BrandService
{
    public function __construct(
        private ImageService $images,
        private SlugService $slugs,
    ) {}

    public function paginate(?string $search): LengthAwarePaginator
    {
        return Brand::query()
            ->withCount('products')
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();
    }

    /** [id => name] for the product form */
    public function options(): Collection
    {
        return Brand::orderBy('name')->pluck('name', 'id');
    }

    public function create(array $data): Brand
    {
        return Brand::create([
            'name' => $data['name'],
            'slug' => $this->slugs->unique(Brand::class, $data['name']),
            'logo' => isset($data['logo']) ? $this->images->store($data['logo'], 'brands') : null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);
    }

    public function update(Brand $brand, array $data): Brand
    {
        $attributes = [
            'name' => $data['name'],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];

        if ($brand->name !== $data['name']) {
            $attributes['slug'] = $this->slugs->unique(Brand::class, $data['name'], $brand->id);
        }

        if (isset($data['logo'])) {
            $attributes['logo'] = $this->images->replace($brand->logo, $data['logo'], 'brands');
        } elseif (! empty($data['remove_logo'])) {
            $this->images->delete($brand->logo);
            $attributes['logo'] = null;
        }

        $brand->update($attributes);

        return $brand;
    }

    /** Products keep selling; they just lose the brand (brand_id is set to null). */
    public function delete(Brand $brand): void
    {
        $this->images->delete($brand->logo);
        $brand->delete();
    }
}
