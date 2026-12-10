<?php

namespace App\Services\Customer;

use App\Enums\OfferTag;
use App\Enums\StoreTemplate;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Services\Admin\StoreSettingsService;
use App\Support\ShopTemplate;
use App\Tenancy\CurrentStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class HomeService
{
    // One row on desktop (6 columns); the rest are behind "View all"
    private const PRODUCTS_PER_SECTION = 6;

    private const JUST_FOR_YOU = 24;

    private const BRAND_OFFERS = 8;

    private const CATEGORY_ROWS = 3;

    /** Offer sections below Flash Sale, in this order */
    private const SECTIONS = [
        OfferTag::NewArrival,
        OfferTag::BestSeller,
        OfferTag::Featured,
    ];

    public function __construct(
        private StoreSettingsService $settings,
        private CurrentStore $store,
        private ShopTemplate $template,
    ) {}

    public function landingData(): array
    {
        $data = [
            'banners' => Banner::active()->ordered()->get(),
            'categories' => Category::active()->ordered()
                ->withCount(['products' => fn ($q) => $q->active()])
                ->get(),
            'flashSale' => $this->flashSale(),
            'sections' => $this->offerSections(),
            'justForYou' => $this->products()->latest('id')->take(self::JUST_FOR_YOU)->get(),
            'testimonials' => $this->testimonials(),
        ];

        // Extra sections only some templates show (Market skips these queries)
        $template = $this->template->current();
        if ($template === StoreTemplate::Beauty) {
            $data['brandOffers'] = $this->brandOffers();
            $data['categoryRows'] = $this->categoryRows($data['categories'], self::CATEGORY_ROWS, 10);
        } elseif ($template === StoreTemplate::Electronics) {
            $data['brandOffers'] = $this->brandOffers();
            $data['categoryRows'] = $this->categoryRows($data['categories'], 6, 8);
        }

        return $data;
    }

    /**
     * Brands with something to sell, best discount first ("Up to 30% off").
     *
     * @return Collection<int, array{brand: Brand, discount: int}>
     */
    private function brandOffers(): Collection
    {
        $discounts = Product::active()
            ->whereNotNull('brand_id')
            ->whereNotNull('discount_price')
            ->selectRaw('brand_id, MAX((price - discount_price) * 100 / price) as best')
            ->groupBy('brand_id')
            ->pluck('best', 'brand_id');

        return Brand::active()
            ->whereHas('products', fn ($q) => $q->active())
            ->get()
            ->map(fn (Brand $brand) => ['brand' => $brand, 'discount' => (int) floor((float) ($discounts[$brand->id] ?? 0))])
            ->sortByDesc('discount')
            ->take(self::BRAND_OFFERS)
            ->values();
    }

    /**
     * A product row for each of the first few categories ("Best of Skincare").
     *
     * @return Collection<int, array{category: Category, products: Collection}>
     */
    private function categoryRows(Collection $categories, int $rows, int $perRow): Collection
    {
        return $categories->filter(fn (Category $c) => $c->products_count > 0)
            ->take($rows)
            ->map(fn (Category $category) => [
                'category' => $category,
                'products' => $this->products()->where('category_id', $category->id)
                    ->orderByRaw('(stock > 0) desc')->latest('id')->take($perRow)->get(),
            ])
            ->filter(fn (array $row) => $row['products']->isNotEmpty())
            ->values();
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
