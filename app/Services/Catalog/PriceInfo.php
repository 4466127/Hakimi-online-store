<?php

declare(strict_types=1);

namespace App\Services\Catalog;

/**
 * قیمتی که به مشتری نشان داده می‌شود: قیمت، قیمت قبلی، درصد و مبلغ تخفیف.
 * مبلغ‌ها رشته‌ی دو رقم اعشار به افغانی هستند (هیچ‌وقت float).
 *
 * جنس چند نوعی با قیمت‌های مختلف (isRange): `price` ارزان‌ترین و `maxPrice` گران‌ترین نوعِ قابل خرید است
 * و کارت جنس «کمترین – بیشترین» نشان می‌دهد (الگو: علی‌بابا). قیمت دقیق بعد از انتخاب نوع در صفحه‌ی جنس.
 */
final readonly class PriceInfo
{
    public function __construct(
        public string $price,
        public ?string $comparePrice = null,
        public int $discountPercent = 0,
        public string $saving = '0.00',
        /** برای جنس چند نوعی: قیمت‌ها فرق دارد و بازه‌ی «کمترین – بیشترین» نشان داده می‌شود. */
        public bool $isRange = false,
        /** گران‌ترین نوع (فقط وقتی isRange). */
        public ?string $maxPrice = null,
        /** بیشترین درصد تخفیف بین نوع‌ها (برای «تا ٪… تخفیف» روی کارت جنس چند قیمتی). */
        public int $bestDiscountPercent = 0,
    ) {}

    public function hasDiscount(): bool
    {
        return $this->discountPercent > 0 && $this->comparePrice !== null;
    }

    /** بزرگ‌ترین تخفیفی که روی کارت گفته می‌شود: جنس تک‌قیمت همان تخفیف خودش، چند قیمتی بیشترینِ نوع‌ها. */
    public function headlineDiscount(): int
    {
        return max($this->hasDiscount() ? $this->discountPercent : 0, $this->bestDiscountPercent);
    }
}
