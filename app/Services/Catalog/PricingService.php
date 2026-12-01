<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Money;
use Illuminate\Support\Collection;

/**
 * تنها جایی که «قیمت نمایشی» ساخته می‌شود. فعلاً: قیمت نوع + قیمت قبلی (تخفیف دستی).
 * در مرحله‌ی ۵ کمپاین‌ها همین‌جا اضافه می‌شود (بیشترین تخفیف؛ جمع نمی‌شود)،
 * بی تغییر در صفحه‌ها و سبد.
 */
class PricingService
{
    /** قیمت یک نوع. */
    public function forVariant(ProductVariant $variant): PriceInfo
    {
        return $this->build((string) $variant->price, $variant->compare_at_price);
    }

    /**
     * قیمت کارت جنس. جنس بی قیمت (بی نوع فعال) null می‌دهد.
     *
     * اگر نوع‌های جنس بارگذاری شده باشد (لیست‌ها، ProductCatalog::forCards)، بازه فقط از نوع‌های **فعال و
     * قابل خرید** همین جنس ساخته می‌شود (هیچ قیمت ساختگی یا قیمتِ نوعِ ناموجود)؛ اگر هیچ نوعی قابل خرید نبود،
     * از نوع‌های فعال (جنس «ناموجود» نشان داده می‌شود). وگرنه از cache روی خود جنس (min/max_price).
     */
    public function forProduct(Product $product): ?PriceInfo
    {
        if ($product->min_price === null) {
            return null;
        }

        if ($product->relationLoaded('variants')) {
            $fromVariants = $this->fromVariants($product->variants);
            if ($fromVariants !== null) {
                return $fromVariants;
            }
        }

        $info = $this->build((string) $product->min_price, $product->min_compare_price);
        $isRange = $product->max_price !== null && Money::compare($product->max_price, $product->min_price) > 0;

        return $isRange
            ? new PriceInfo($info->price, $info->comparePrice, $info->discountPercent, $info->saving, true, Money::of($product->max_price), $info->discountPercent)
            : $info;
    }

    /**
     * بازه‌ی قیمت از نوع‌های همین جنس: قابل خریدها، وگرنه فعال‌ها. null اگر نوع فعالی نیست.
     *
     * @param  Collection<int, ProductVariant>  $variants
     */
    public function fromVariants(Collection $variants): ?PriceInfo
    {
        $active = $variants->filter(fn (ProductVariant $v): bool => (bool) $v->is_active);
        $available = $active->filter(fn (ProductVariant $v): bool => $v->isAvailable());
        $pool = ($available->isNotEmpty() ? $available : $active)
            ->sort(fn (ProductVariant $a, ProductVariant $b): int => Money::compare($a->price, $b->price))
            ->values();

        if ($pool->isEmpty()) {
            return null;
        }

        $cheapest = $pool->first();
        $dearest = $pool->last();
        $info = $this->forVariant($cheapest);
        $best = (int) $pool->max(fn (ProductVariant $v): int => $v->discountPercent());

        if (Money::compare($dearest->price, $cheapest->price) <= 0) {
            return new PriceInfo($info->price, $info->comparePrice, $info->discountPercent, $info->saving, false, null, $best);
        }

        return new PriceInfo($info->price, $info->comparePrice, $info->discountPercent, $info->saving, true, Money::of($dearest->price), $best);
    }

    private function build(string $price, ?string $comparePrice): PriceInfo
    {
        $price = Money::of($price);
        $percent = Money::discountPercent($price, $comparePrice);

        if ($percent === 0 || $comparePrice === null) {
            return new PriceInfo($price);
        }

        return new PriceInfo($price, Money::of($comparePrice), $percent, Money::sub($comparePrice, $price), false, null, $percent);
    }
}
