<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Attribute;
use App\Models\AttributeOption;
use App\Models\Brand;
use App\Support\Num;
use Illuminate\Support\Collection;

/**
 * کمک‌های کشف اجناس در صفحه‌ی دسته و جستجو (۱۰ قوس ۱۴۰۵، الگو: علی‌بابا):
 *  - active():       «چیپ» هر فیلتر روشن با × که فقط همان فیلتر را برمی‌دارد
 *  - pricePresets(): چند بازه‌ی قیمت آماده از کمترین و بیشترین قیمتِ واقعیِ همین مجموعه (هیچ عدد ساختگی)
 * هر دو فقط لینک GET می‌سازند (بی جاوااسکریپت هم کار می‌کند).
 */
final class ListingChips
{
    /**
     * @param  array{brands: Collection<int, Brand>, attributes: list<array{attribute: Attribute, options: Collection<int, AttributeOption>}>}  $facets
     * @param  array<string, mixed>  $query  پارامترهای فعلی آدرس
     * @return list<array{label: string, url: string}>
     */
    public static function active(ListingFilters $filters, array $facets, string $baseUrl, array $query): array
    {
        unset($query['page']);
        $chips = [];

        foreach ($filters->brandIds as $id) {
            $brand = $facets['brands']->firstWhere('id', $id);
            if ($brand === null) {
                continue;
            }
            $next = $query;
            $next['brand'] = self::without($query['brand'] ?? [], $id);
            $chips[] = ['label' => (string) $brand->name, 'url' => self::url($baseUrl, $next)];
        }

        if ($filters->minPrice !== null || $filters->maxPrice !== null) {
            $next = $query;
            unset($next['min'], $next['max']);
            $chips[] = [
                'label' => (string) __('store.listing.chip_price', ['range' => self::rangeLabel(
                    $filters->minPrice !== null ? (int) $filters->minPrice : null,
                    $filters->maxPrice !== null ? (int) $filters->maxPrice : null,
                )]),
                'url' => self::url($baseUrl, $next),
            ];
        }

        foreach (['in_stock' => $filters->inStock, 'on_sale' => $filters->onSale] as $key => $on) {
            if ($on) {
                $next = $query;
                unset($next[$key]);
                $chips[] = ['label' => (string) __('store.listing.chip_'.$key), 'url' => self::url($baseUrl, $next)];
            }
        }

        foreach ($filters->options as $attributeId => $optionIds) {
            $facet = collect($facets['attributes'])->first(fn (array $f): bool => $f['attribute']->id === $attributeId);
            if ($facet === null) {
                continue;
            }
            foreach ($optionIds as $optionId) {
                $option = $facet['options']->firstWhere('id', $optionId);
                if ($option === null) {
                    continue;
                }
                $next = $query;
                $next['f'] = (array) ($query['f'] ?? []);
                $next['f'][$attributeId] = self::without($next['f'][$attributeId] ?? [], $optionId);
                $chips[] = [
                    'label' => $facet['attribute']->tr('name').': '.$option->tr('value'),
                    'url' => self::url($baseUrl, $next),
                ];
            }
        }

        return $chips;
    }

    /**
     * چهار بازه‌ی قیمت گرد از کمترین تا بیشترین قیمتِ همین مجموعه. اگر همه یک قیمت دارند، خالی.
     *
     * @return list<array{min: int|null, max: int|null, label: string}>
     */
    public static function pricePresets(?string $min, ?string $max): array
    {
        if ($min === null || $max === null) {
            return [];
        }
        $low = (int) floor((float) $min);
        $high = (int) ceil((float) $max);
        if ($high - $low < 40) {
            return [];
        }

        $cuts = [];
        foreach ([1, 2, 3] as $k) {
            $cut = self::nice($low + (($high - $low) * $k / 4));
            if ($cut > $low && $cut < $high && ! in_array($cut, $cuts, true)) {
                $cuts[] = $cut;
            }
        }
        if ($cuts === []) {
            return [];
        }

        $presets = [['min' => null, 'max' => $cuts[0]]];
        for ($i = 0; $i < count($cuts) - 1; $i++) {
            $presets[] = ['min' => $cuts[$i], 'max' => $cuts[$i + 1]];
        }
        $presets[] = ['min' => end($cuts), 'max' => null];

        return array_map(fn (array $p): array => $p + ['label' => self::rangeLabel($p['min'], $p['max'])], $presets);
    }

    private static function rangeLabel(?int $min, ?int $max): string
    {
        return match (true) {
            $min !== null && $max !== null => (string) __('store.listing.price_between', ['min' => Num::format($min), 'max' => Num::format($max)]),
            $max !== null => (string) __('store.listing.price_upto', ['max' => Num::format($max)]),
            default => (string) __('store.listing.price_above', ['min' => Num::format((int) $min)]),
        };
    }

    /** عدد گرد با دو رقم معنادار (۱۲۳۴ ← ۱۲۰۰، ۵۶۷۸۹ ← ۵۷۰۰۰، ۸۷ ← ۹۰). */
    private static function nice(float $value): int
    {
        if ($value < 100) {
            return (int) (round($value / 10) * 10);
        }
        $magnitude = 10 ** ((int) floor(log10($value)) - 1);

        return (int) (round($value / $magnitude) * $magnitude);
    }

    /** @return list<int> */
    private static function without(mixed $values, int $remove): array
    {
        return array_values(array_filter(
            array_map('intval', (array) $values),
            fn (int $v): bool => $v > 0 && $v !== $remove,
        ));
    }

    /** @param  array<string, mixed>  $query */
    private static function url(string $baseUrl, array $query): string
    {
        $query = array_filter($query, fn ($v): bool => $v !== [] && $v !== null && $v !== '');
        if (isset($query['f']) && is_array($query['f'])) {
            $query['f'] = array_filter($query['f'], fn ($v): bool => $v !== [] && $v !== null);
            if ($query['f'] === []) {
                unset($query['f']);
            }
        }

        return $query === [] ? $baseUrl : $baseUrl.'?'.http_build_query($query);
    }
}
