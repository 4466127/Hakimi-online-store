<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\SellerStatus;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\StoreInfo;
use App\Support\Money;
use App\Support\Num;

/**
 * داده‌ی آماده‌ی کارت جنس (الگو: کارت‌های علی‌بابا، با برند و رنگ‌های بازارک).
 *
 * قاعده‌ی مهم: هر چیزی روی کارت از داده‌ی واقعی است، هیچ عدد ساختگی:
 *  - قیمت یا بازه‌ی قیمت فقط از نوع‌های فعال و قابل خرید همین جنس (PricingService)
 *  - «پرفروش» و «… فروش» از خط‌های سفارش‌های واقعی (`sold_qty` از ProductCatalog::forCards)
 *  - «تازه» از تاریخ انتشار جنس
 *  - «تأییدشده» فقط برای فروشنده‌ای که مدیر واقعاً تأییدش کرده (status=approved و approved_at)
 *  - امتیاز و نظر مشتری نیست، چون جدول نظرها هنوز ساخته نشده (تصمیم صاحب پروژه)
 *
 * تنظیم عددها: config('store.catalog').
 */
class ProductCardPresenter
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly StoreInfo $store,
    ) {}

    /**
     * @return array{
     *   id: int, name: string, url: string, quickUrl: string,
     *   image: ProductImage|null, hoverImage: ProductImage|null, imageCount: int,
     *   price: PriceInfo|null, priceText: string|null, compareText: string|null, discount: int, upTo: bool,
     *   inStock: bool, fewLeft: string|null,
     *   isNew: bool, isBestseller: bool, soldText: string|null,
     *   seller: array{name: string, own: bool, verified: bool}
     * }
     */
    public function present(Product $product): array
    {
        $price = $this->pricing->forProduct($product);
        $images = $product->relationLoaded('images') ? $product->images : $product->images()->get();
        $primary = $product->primaryImage();
        $hover = $primary === null ? null : $images->first(fn (ProductImage $img): bool => $img->id !== $primary->id);
        $inStock = $product->isInStock();
        $sold = max(0, (int) ($product->getAttribute('sold_qty') ?? 0));

        $priceText = null;
        $compareText = null;
        if ($price !== null) {
            $priceText = $price->isRange ? Money::formatRange($price->price, $price->maxPrice) : Money::format($price->price);
            // قیمت قبلی خط‌خورده فقط برای جنس تک‌قیمت (خط زدن یک بازه گیج‌کننده است)
            $compareText = ! $price->isRange && $price->hasDiscount() ? Money::format((string) $price->comparePrice) : null;
        }

        return [
            'id' => (int) $product->id,
            'name' => $product->tr('name'),
            'url' => $product->url(),
            'quickUrl' => route('product.quick', ['slug' => $product->slug]),
            'image' => $primary,
            'hoverImage' => $hover,
            'imageCount' => $images->count(),
            'price' => $price,
            'priceText' => $priceText,
            'compareText' => $compareText,
            'discount' => $price?->headlineDiscount() ?? 0,
            'upTo' => $price !== null && $price->isRange,
            'inStock' => $inStock,
            'fewLeft' => $inStock ? $this->fewLeft($product) : null,
            'isNew' => $this->isNew($product),
            'isBestseller' => $sold >= (int) config('store.catalog.bestseller_min_sold', 10),
            'soldText' => $sold >= (int) config('store.catalog.show_sold_min', 3)
                ? (string) __('store.card.sold', ['n' => Num::format((string) $sold)])
                : null,
            'seller' => $this->seller($product),
        ];
    }

    private function isNew(Product $product): bool
    {
        $days = (int) config('store.catalog.new_days', 14);

        return $days > 0 && $product->published_at !== null && $product->published_at->gte(now()->subDays($days));
    }

    /**
     * «تنها … عدد باقی مانده» فقط وقتی جنس یک نوعِ قابل خرید دارد و موجودی‌اش به حد هشدارِ تعیین‌شده
     * در پنل رسیده (همان قاعده‌ی صفحه‌ی جنس).
     */
    private function fewLeft(Product $product): ?string
    {
        if (! $product->relationLoaded('variants')) {
            return null;
        }
        $available = $product->variants->filter(fn (ProductVariant $v): bool => $v->is_active && $v->isAvailable());
        if ($available->count() !== 1) {
            return null;
        }
        $variant = $available->first();
        if ($variant->allow_backorder || ! $variant->isLowStock()) {
            return null;
        }

        return (string) __('store.product.few_left', ['n' => Num::format($variant->availableQty(), 0)]);
    }

    /** @return array{name: string, own: bool, verified: bool} */
    private function seller(Product $product): array
    {
        if ($product->seller_id === null) {
            return ['name' => $this->store->name(), 'own' => true, 'verified' => false];
        }
        $seller = $product->relationLoaded('seller') ? $product->seller : $product->seller()->first();
        $verified = $seller !== null && $seller->status === SellerStatus::Approved && $seller->approved_at !== null;

        return ['name' => (string) ($seller?->store_name ?: __('store.card.seller_fallback')), 'own' => false, 'verified' => $verified];
    }
}
