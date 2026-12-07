<?php

namespace App\Services\Admin;

use App\Models\Banner;
use App\Services\ImageService;
use Illuminate\Database\Eloquent\Collection;

class BannerService
{
    public function __construct(private ImageService $images) {}

    public function all(): Collection
    {
        return Banner::ordered()->get();
    }

    public function create(array $data): Banner
    {
        return Banner::create([
            ...$this->fields($data),
            'image' => $this->images->store($data['image'], 'banners'),
        ]);
    }

    public function update(Banner $banner, array $data): Banner
    {
        $attributes = $this->fields($data);

        if (isset($data['image'])) {
            $attributes['image'] = $this->images->replace($banner->image, $data['image'], 'banners');
        }

        $banner->update($attributes);

        return $banner;
    }

    public function delete(Banner $banner): void
    {
        $this->images->delete($banner->image);
        $banner->delete();
    }

    private function fields(array $data): array
    {
        return [
            'title' => $data['title'] ?? null,
            'subtitle' => $data['subtitle'] ?? null,
            'link' => $data['link'] ?? null,
            'button_text' => $data['button_text'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];
    }
}
