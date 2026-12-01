<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\ListingFilters;
use App\Services\Catalog\PricingService;
use App\Services\Catalog\ProductCatalog;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * پیشنهاد جستجو هنگام نوشتن در سربرگ (۱۰ قوس ۱۴۰۵): چند دسته و چند جنس مرتبط با عکس کوچک و قیمت.
 * همان قاعده‌ی دیده شدن و همان جستجوی صفحه‌ی جستجو (ProductCatalog). فقط متن ساده برمی‌گردد
 * (جاوااسکریپت با x-text نشان می‌دهد، نه HTML).
 */
class SearchSuggestController extends Controller
{
    public function __invoke(Request $request, ProductCatalog $catalog, PricingService $pricing): JsonResponse
    {
        $filters = ListingFilters::fromRequest($request, 'relevance');

        if (! $filters->hasSearch()) {
            return $this->respond([], [], null);
        }

        $products = $catalog->suggest($filters)->map(function (Product $product) use ($pricing): array {
            $price = $pricing->forProduct($product);
            $image = $product->primaryImage();

            return [
                'name' => $product->tr('name'),
                'url' => $product->url(),
                'image' => $image?->url(300),
                'price' => $price === null ? null : ($price->isRange ? Money::formatRange($price->price, $price->maxPrice) : Money::format($price->price)),
            ];
        })->values()->all();

        $categories = $catalog->matchingCategories($filters, 4)
            ->map(fn (Category $category): array => ['name' => $category->tr('name'), 'url' => $category->url()])
            ->values()->all();

        return $this->respond($products, $categories, route('search', ['q' => $filters->query]));
    }

    /**
     * @param  list<array<string, mixed>>  $products
     * @param  list<array<string, string>>  $categories
     */
    private function respond(array $products, array $categories, ?string $allUrl): JsonResponse
    {
        // noindex را SecurityHeaders می‌فرستد (زیر /search)
        return response()->json(['products' => $products, 'categories' => $categories, 'all' => $allUrl]);
    }
}
