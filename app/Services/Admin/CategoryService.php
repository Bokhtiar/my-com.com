<?php

namespace App\Services\Admin;

use App\Exceptions\ServiceException;
use App\Models\Category;
use App\Services\ImageService;
use App\Services\SlugService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class CategoryService
{
    public function __construct(
        private ImageService $images,
        private SlugService $slugs,
    ) {}

    public function paginate(?string $search): LengthAwarePaginator
    {
        return Category::query()
            ->withCount('products')
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->ordered()
            ->paginate(20)
            ->withQueryString();
    }

    /** [id => name] for product form dropdowns */
    public function options(): Collection
    {
        return Category::ordered()->pluck('name', 'id');
    }

    public function create(array $data): Category
    {
        return Category::create([
            'name' => $data['name'],
            'slug' => $this->slugs->unique(Category::class, $data['name']),
            'image' => isset($data['image']) ? $this->images->store($data['image'], 'categories') : null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);
    }

    public function update(Category $category, array $data): Category
    {
        $attributes = [
            'name' => $data['name'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];

        if ($category->name !== $data['name']) {
            $attributes['slug'] = $this->slugs->unique(Category::class, $data['name'], $category->id);
        }

        if (isset($data['image'])) {
            $attributes['image'] = $this->images->replace($category->image, $data['image'], 'categories');
        } elseif (! empty($data['remove_image'])) {
            $this->images->delete($category->image);
            $attributes['image'] = null;
        }

        $category->update($attributes);

        return $category;
    }

    public function delete(Category $category): void
    {
        $count = $category->products()->count();

        if ($count > 0) {
            throw new ServiceException("\"{$category->name}\" has {$count} product(s). Move or delete them first.");
        }

        $this->images->delete($category->image);
        $category->delete();
    }
}
