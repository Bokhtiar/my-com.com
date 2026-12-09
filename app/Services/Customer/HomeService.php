<?php

namespace App\Services\Customer;

use App\Enums\OfferTag;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;

class HomeService
{
    // One full row on desktop (4 columns); the rest are behind "View all"
    private const PRODUCTS_PER_SECTION = 4;

    /** Order of the offer sections on the home page */
    private const SECTIONS = [
        OfferTag::FlashSale,
        OfferTag::NewArrival,
        OfferTag::BestSeller,
        OfferTag::Featured,
    ];

    public function landingData(): array
    {
        return [
            'banners' => Banner::active()->ordered()->get(),
            'categories' => Category::active()->ordered()
                ->withCount(['products' => fn ($q) => $q->active()])
                ->get(),
            'sections' => $this->offerSections(),
        ];
    }

    /**
     * Products grouped by offer tag. Empty sections are left out.
     *
     * @return Collection<int, array{tag: OfferTag, products: Collection}>
     */
    private function offerSections(): Collection
    {
        return collect(self::SECTIONS)
            ->map(fn (OfferTag $tag) => [
                'tag' => $tag,
                'products' => Product::active()
                    ->tagged($tag)
                    ->whereHas('category', fn ($q) => $q->active())
                    ->with(['mainImage', 'category:id,name', 'variants'])
                    ->latest('id')
                    ->take(self::PRODUCTS_PER_SECTION)
                    ->get(),
            ])
            ->filter(fn (array $section) => $section['products']->isNotEmpty())
            ->values();
    }
}
