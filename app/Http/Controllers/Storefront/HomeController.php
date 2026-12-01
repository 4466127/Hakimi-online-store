<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\DiscountCode;
use App\Models\HomeVideo;
use App\Services\Catalog\ProductCatalog;
use App\Services\CategoryMenu;
use App\Services\StoreInfo;
use Illuminate\Contracts\View\View;

/**
 * صفحه‌ی اصلی فروشگاه.
 * بنرها، نوار اعتماد، کد تخفیف سایت، معرفی، دسته‌ها، پنل‌های «پیشنهاد ویژه» و «تخفیف‌ها»، ویدیوها،
 * «تازه‌ترین‌ها» و بازدیدهای اخیر (۱۰ قوس ۱۴۰۵، الگو: علی‌بابا).
 */
class HomeController extends Controller
{
    public function __invoke(StoreInfo $store, CategoryMenu $menu, ProductCatalog $catalog): View
    {
        $featured = $catalog->home(true);
        // پنل «تخفیف‌های بازارک» (۱۰ قوس ۱۴۰۵، الگو: پنل‌های رنگی علی‌بابا): فقط تخفیف واقعی، بی تکرار «ویژه»
        $deals = $catalog->onSale(8, $featured->pluck('id')->all());
        $shown = $featured->pluck('id')->merge($deals->pluck('id'));

        return view('storefront.home', [
            'store' => $store,
            'categories' => $menu->tree(),
            // بنرهای روشن به ترتیب (حداکثر ۵؛ مرحله‌ی ۹-۴)
            'banners' => Banner::query()->forHome()->get(),
            // کد تخفیف سایت با کاپی و شمارش معکوس، و ویدیوهای اجناس (۵ قوس ۱۴۰۵)
            'promo' => DiscountCode::sitePromo(),
            'videos' => HomeVideo::query()->forHome()->get(),
            'featured' => $featured,
            'deals' => $deals,
            // تازه‌ها: همانی که در «ویژه» یا «تخفیف‌ها» آمده تکرار نشود (۱۰ تا: دو ردیف پنج‌تایی در کمپیوتر)
            'latest' => $catalog->home(false, 10 + $shown->count())->reject(fn ($p) => $shown->contains($p->id))->take(10)->values(),
        ]);
    }
}
