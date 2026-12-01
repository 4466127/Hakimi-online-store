<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\SlugRedirect;
use App\Services\Catalog\ProductCatalog;
use App\Services\Catalog\ProductPage;
use App\Services\Catalog\ProductSpecs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * صفحه‌ی یک جنس: گالری، انتخاب نوع (سایز/رنگ)، قیمت، مشخصات، جنس مرتبط.
 * و دو تکه‌ی سبک برای جاوااسکریپت (۱۰ قوس ۱۴۰۵، الگو: علی‌بابا):
 *  - quick:  «نگاه سریع» (پنجره روی همان صفحه؛ افزودن به سبد با همان فورم سبد)
 *  - cards:  کارت چند جنس (علاقه‌مندی‌ها و بازدیدهای اخیرِ ذخیره در دستگاه مشتری)
 */
class ProductController extends Controller
{
    public function show(Request $request, string $slug, ProductCatalog $catalog, ProductPage $page, ProductSpecs $specs): View|RedirectResponse
    {
        $product = Product::query()->where('slug', $slug)->first();

        if ($product === null) {
            // آدرس قدیمی: دائمی (۳۰۱) به آدرس تازه
            $targetId = SlugRedirect::targetFor('product', $slug);
            $target = $targetId === null ? null : Product::query()->find($targetId);
            abort_if($target === null, 404);

            return redirect()->route('product.show', ['slug' => $target->slug], 301);
        }

        $product->load(['category', 'brand', 'seller']);

        $visible = $this->isVisible($product);
        // مدیر پنل پیش‌نمایش پیش‌نویس و غیرفعال را هم می‌بیند
        $preview = ! $visible && (bool) $request->user('web')?->role->canManageContent();
        abort_unless($visible || $preview, 404);

        if ($visible) {
            $this->countView($request, $product);
        }

        return view('storefront.products.show', [
            'product' => $product,
            'category' => $product->category,
            'ancestors' => $product->category->ancestors(),
            'preview' => $preview,
            'data' => $page->build($product),
            'specs' => $specs->for($product),
            'related' => $visible ? $catalog->related($product) : collect(),
        ]);
    }

    /**
     * «نگاه سریع»: تکه‌ی HTML (بی سربرگ و پاورقی) با گالری، نوع‌ها، قیمت هر نوع، موجودی و فورم «افزودن به سبد».
     * فقط جنس دیده‌شدنی (پیش‌نمایش مدیر این‌جا نیست؛ صفحه‌ی کامل را ببیند). بازدید شمرده نمی‌شود.
     */
    public function quick(string $slug, ProductPage $page, ProductSpecs $specs): View
    {
        $product = Product::query()->where('slug', $slug)->first();
        abort_if($product === null, 404);
        $product->load(['category', 'brand', 'seller']);
        abort_unless($this->isVisible($product), 404);

        return view('storefront.products.quick', [
            'product' => $product,
            'data' => $page->build($product),
            'specs' => array_slice($specs->for($product), 0, 6),
        ]);
    }

    /**
     * کارت چند جنس به ترتیب شناسه‌ها: ?ids=12,5,9 (حداکثر ProductCatalog::MAX_CARD_IDS). فقط جنس دیده‌شدنی.
     * خروجی فقط چند <li> است که جاوااسکریپت در لیست می‌گذارد؛ خالی یعنی چیزی برای نشان دادن نیست.
     */
    public function cards(Request $request, ProductCatalog $catalog): Response
    {
        $raw = $request->query('ids');
        $ids = is_string($raw)
            ? array_map('intval', array_filter(explode(',', $raw), fn (string $id): bool => ctype_digit(trim($id))))
            : [];
        $exclude = (int) $request->query('exclude', 0);
        $products = $catalog->byIds(array_values(array_filter($ids, fn (int $id): bool => $id !== $exclude)));

        // noindex را SecurityHeaders می‌فرستد (SeoController::PRIVATE_PATHS)
        return response()->view('storefront.partials.card-items', ['products' => $products]);
    }

    /** همان قاعده‌ی دیده شدن لیست‌ها: دسته و بالادست‌هایش فعال، جنس منتشرشده (و فروشنده‌ی تأییدشده). */
    private function isVisible(Product $product): bool
    {
        return $product->category !== null
            && $product->category->isVisible()
            && Product::query()->published()->whereKey($product->id)->exists();
    }

    /** هر نشست (مرورگر) یک بار برای هر جنس شمرده می‌شود؛ بی تغییر دادن «آخرین تغییر» و بی ثبت در تاریخچه. */
    private function countView(Request $request, Product $product): void
    {
        $seen = (array) $request->session()->get('viewed_products', []);
        if (in_array($product->id, $seen, true)) {
            return;
        }
        DB::table('products')->where('id', $product->id)->increment('views_count');
        $request->session()->put('viewed_products', array_slice([...$seen, $product->id], -100));
    }
}
