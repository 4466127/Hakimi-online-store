<?php

declare(strict_types=1);

use App\Models\Category;
use Database\Seeders\CatalogTaxonomySeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * زیردسته‌های برند به الگوی دیجی‌کالا (خواست صاحب پروژه، ۷ قوس ۱۴۰۵):
 * لپتاپ (دل، اچ‌پی، لنوو، ایسوس، مایکروسافت، اپل، ایسر)، تبلت (سامسونگ، آیپد، شیائومی و لنوو)، موبایل نوکیا.
 *
 * - فقط **افزودن**: دسته‌ای که همین آدرس را دارد (حتی در سطل زباله) دوباره ساخته نمی‌شود؛ هیچ دسته،
 *   جنس یا نامی عوض یا پاک نمی‌شود. اگر دسته‌ی بالادست نیست (دیتابیس تازه)، کاری نمی‌کند و
 *   CatalogTaxonomySeeder بعداً همین‌ها را می‌سازد.
 * - مشخصه‌ها از دسته‌ی بالادست به ارث می‌رسد (لپتاپ ← RAM، پروسسور، …).
 */
return new class extends Migration
{
    public function up(): void
    {
        CatalogTaxonomySeeder::addSubcategories(CatalogTaxonomySeeder::BRAND_SUBCATEGORIES);
        Cache::forget(Category::MENU_CACHE_KEY);
    }

    public function down(): void
    {
        // عمداً خالی: ممکن است جنس در این دسته‌ها گذاشته شده باشد
    }
};
