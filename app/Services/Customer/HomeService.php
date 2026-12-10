<?php

namespace App\Services\Customer;

use App\Enums\OfferTag;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Services\Admin\StoreSettingsService;
use App\Tenancy\CurrentStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class HomeService
{
    // One row on desktop (6 columns); the rest are behind "View all"
    private const PRODUCTS_PER_SECTION = 6;

    private const JUST_FOR_YOU = 24;

    /** Offer sections below Flash Sale, in this order */
    private const SECTIONS = [
        OfferTag::NewArrival,
        OfferTag::BestSeller,
        OfferTag::Featured,
    ];

    public function __construct(
        private StoreSettingsService $settings,
        private CurrentStore $store,
    ) {}

    public function landingData(): array
    {
        return [
            'banners' => Banner::active()->ordered()->get(),
            'categories' => Category::active()->ordered()
                ->withCount(['products' => fn ($q) => $q->active()])
                ->get(),
            'flashSale' => $this->flashSale(),
            'sections' => $this->offerSections(),
            'justForYou' => $this->products()->latest('id')->take(self::JUST_FOR_YOU)->get(),
            'testimonials' => $this->testimonials(),
        ];
    }

    /**
     * Flash Sale products and when the sale ends.
     * Hidden once the end time has passed; with no end time set it shows without a timer.
     *
     * @return array{products: Collection, ends_at: ?Carbon}|null
     */
    private function flashSale(): ?array
    {
        $endsAt = $this->store->get() ? $this->settings->flashSaleEndsAt($this->store->get()) : null;

        if ($endsAt?->isPast()) {
            return null;
        }

        $products = $this->products()->tagged(OfferTag::FlashSale)->latest('id')->take(self::PRODUCTS_PER_SECTION)->get();

        return $products->isEmpty() ? null : ['products' => $products, 'ends_at' => $endsAt];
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
                'products' => $this->products()->tagged($tag)->latest('id')->take(self::PRODUCTS_PER_SECTION)->get(),
            ])
            ->filter(fn (array $section) => $section['products']->isNotEmpty())
            ->values();
    }

    /** Latest approved reviews with a comment, for "What customers say" */
    private function testimonials(): Collection
    {
        return Review::approved()
            ->whereNotNull('comment')
            ->whereHas('product', fn ($q) => $q->active())
            ->with('product.mainImage')
            ->latest('id')
            ->take(6)
            ->get();
    }

    /** Visible products with what a card needs */
    private function products(): Builder
    {
        return Product::active()
            ->whereHas('category', fn ($q) => $q->active())
            ->with(ProductService::CARD_RELATIONS)
            ->withSold();
    }
}
