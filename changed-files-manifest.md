# فهرست فایل‌های تغییرکرده — شاخه‌ی `bazarak-alibaba-ui-improvements`

> **کار:** کارت‌ها، نگاه سریع و کشف اجناس به الگوی علی‌بابا (۱۰ قوس ۱۴۰۵ / ۲۰۲۶-۱۲-۰۱)؛ با برند، رنگ، زبان دری و راست‌چینی بازارک.
> **پایه:** `main` در کامیت `84f1c39`. **در `main` ادغام نشده.**
> **دیتابیس:** بی migration، بی جدول یا ستون تازه. **بسته‌ی تازه (Composer/npm):** هیچ.
> **دست نخورده:** `CheckoutService`، `OrderStateMachine`، `StockLedger`، `PaymentStateMachine`، `CartService`، کمیسیون و تسویه‌ی فروشنده، حساب‌پی، پنل مدیریت.
> **تست:** ۲۲ تست تازه؛ همه‌ی ۵۶۱ تست سبز (۶ رد مثل پیش). Pint سبز.
> **حجم فایل‌های ساخته‌شده (gzip):** CSS از ۱۰٫۷ به ۱۲٫۸ کیلوبایت، JS از ۲۳٫۱ به ۲۵٫۴ کیلوبایت.

## اضافه شده (۲۰)

| فایل | کار |
|---|---|
| `app/Http/Controllers/Storefront/SearchSuggestController.php` | `GET /search/suggest`: پیشنهاد جستجو (JSON متن ساده) |
| `app/Services/Catalog/ProductCardPresenter.php` | داده‌ی کارت جنس، فقط از داده‌ی واقعی (قیمت/بازه، تخفیف، تازه، پرفروش، فروش، کم‌موجودی، فروشنده‌ی تأییدشده) |
| `app/Services/Catalog/ListingChips.php` | چیپ فیلترهای روشن با × و بازه‌های قیمت آماده از کمترین/بیشترین واقعی |
| `resources/js/shop-ui.js` | Alpine: علاقه‌مندی‌ها و بازدیدهای اخیر (localStorage)، کارت (عکس دوم با موس)، نگاه سریع، گالری، ردیف کارت‌ها، پیشنهاد جستجو، پیام کوتاه |
| `resources/views/components/storefront/product-mini.blade.php` | کارت کوچک پنل‌های رنگی صفحه‌ی اصلی |
| `resources/views/components/storefront/quick-view.blade.php` | پنجره‌ی «نگاه سریع» (`<dialog>`) |
| `resources/views/components/storefront/toast.blade.php` | پیام کوتاه پایین صفحه (مثلاً «به علاقه‌مندی‌ها اضافه شد — دیدن») |
| `resources/views/storefront/partials/card-items.blade.php` | پاسخ `/products/cards` (چند `<li>` کارت) |
| `resources/views/storefront/partials/recently-viewed.blade.php` | بخش «بازدیدهای اخیر شما» |
| `resources/views/storefront/products/partials/gallery.blade.php` | گالری مشترک صفحه‌ی جنس و نگاه سریع (ورق زدن، کشیدن، کلید، بزرگ‌نمایی) |
| `resources/views/storefront/products/partials/variant-options.blade.php` | انتخاب نوع (از صفحه‌ی جنس جدا شد؛ همان خروجی) |
| `resources/views/storefront/products/partials/price-box.blade.php` | قیمت نوع، قیمت قبلی، موجودی + «قیمت نوع‌ها» (از صفحه‌ی جنس جدا شد) |
| `resources/views/storefront/products/partials/buy-form.blade.php` | همان فورم `cart.add`، واتساپ و تماس (از صفحه‌ی جنس جدا شد) |
| `resources/views/storefront/products/partials/wishlist-button.blade.php` | دکمه‌ی قلب صفحه‌ی جنس و نگاه سریع |
| `resources/views/storefront/products/quick.blade.php` | تکه‌ی HTML «نگاه سریع» (`GET /quick/{slug}`) |
| `resources/views/storefront/wishlist.blade.php` | صفحه‌ی «علاقه‌مندی‌ها» (`/wishlist`) |
| `tests/Feature/ShopDiscoveryUiTest.php` | ۲۲ تست: بازه‌ی قیمت، نشان‌های واقعی، پرفروش از سفارش‌ها، نگاه سریع، کارت‌ها، پیشنهاد جستجو، فیلتر تخفیف‌دار، چیپ‌ها، صفحه‌ی اصلی |
| `public/build/assets/app-DG1wK9iy.css` | CSS ساخته‌شده (`npm run build`) |
| `public/build/assets/app-DeFDrKul.js` | JS ساخته‌شده (`npm run build`) |
| `changed-files-manifest.md` | همین فهرست |

## تغییر کرده (۳۲)

### کد
| فایل | تغییر |
|---|---|
| `app/Http/Controllers/Storefront/HomeController.php` | پنل «تخفیف‌ها» (`deals`)؛ «تازه‌ها» ۱۰ تا و بی تکرار ویژه/تخفیف |
| `app/Http/Controllers/Storefront/ProductController.php` | `quick()` و `cards()`؛ قاعده‌ی دیده شدن در یک تابع (`isVisible`) |
| `app/Http/Controllers/Storefront/SeoController.php` | `/quick/`، `/products/cards`، `/wishlist` در صفحه‌های خصوصی (noindex، robots) |
| `app/Providers/AppServiceProvider.php` | محدودیت `storefront-browse` (۱۲۰ در دقیقه) |
| `app/Services/Catalog/ListingFilters.php` | فیلتر `on_sale` (فقط تخفیف‌دار) |
| `app/Services/Catalog/PriceInfo.php` | `maxPrice`، `bestDiscountPercent`، `headlineDiscount()` (اختیاری؛ سبد بی تغییر) |
| `app/Services/Catalog/PricingService.php` | بازه از نوع‌های قابل خرید (`fromVariants`)؛ بی نوع بارگذاری‌شده مثل پیش |
| `app/Services/Catalog/ProductCatalog.php` | `forCards()`، `soldQtySubquery()` (فروش واقعی)، `byIds()`، `suggest()`، `onSale()`، فیلتر تخفیف‌دار، «پرفروش‌ترین» با فروش واقعی |
| `app/Services/Catalog/ProductPage.php` | `range` («قیمت نوع‌ها») |
| `app/Support/Money.php` | `formatRange()` فقط برای نمایش؛ `format()` همان خروجی |
| `config/store.php` | بخش `catalog` (مرز «تازه»، «پرفروش»، «… فروش») |
| `routes/web.php` | `/quick/{slug}`، `/products/cards`، `/search/suggest`، `/wishlist` |
| `resources/js/app.js` | ثبت `shop-ui.js` |
| `lang/fa/store.php` | متن‌های دری: `card`، `quick`، `wishlist`، `recent`، `suggest`، فیلترها، پنل‌ها |

### ظاهر
| فایل | تغییر |
|---|---|
| `resources/views/components/storefront/product-card.blade.php` | کارت تازه به الگوی علی‌بابا |
| `resources/views/components/storefront/header.blade.php` | جستجو با دکمه و پیشنهاد هنگام نوشتن؛ قلب علاقه‌مندی‌ها با شمار؛ لینک در منوی حساب |
| `resources/views/components/storefront/footer.blade.php` | لینک «علاقه‌مندی‌ها» |
| `resources/views/storefront/account/show.blade.php` | لینک «علاقه‌مندی‌ها» |
| `resources/views/storefront/home.blade.php` | نوار اعتماد بالا، پنل‌های رنگی، «تازه‌ترین» ۵ستونی، بازدیدهای اخیر |
| `resources/views/storefront/layouts/app.blade.php` | پنجره‌ی نگاه سریع و پیام کوتاه |
| `resources/views/storefront/partials/listing.blade.php` | تخفیف‌دار، بازه‌های قیمت، چیپ‌ها، شبکه‌ی پرتراکم‌تر |
| `resources/views/storefront/products/show.blade.php` | تکه‌های مشترک، گالری تازه، قلب، «تأییدشده»، بازدیدهای اخیر |
| `public/build/manifest.json` | نام فایل‌های ساخته‌شده‌ی تازه |

### اسناد
| فایل | تغییر |
|---|---|
| `ARCHITECTURE.md` | بخش ۶-۱ (کارت‌ها و کشف اجناس)، ۷-۲ (بازه‌ی قیمت)، ۷-۹ (جستجو و فیلتر) |
| `DATABASE.md` | یادداشت `sold_count` (هنوز پر نمی‌شود؛ فروش از `order_items`) |
| `ROADMAP.md` | این کار، منتظر امتحان |
| `CHANGELOG.md` | لیست تغییرات ۱۰ قوس ۱۴۰۵ |
| `progress.md` | چه شد و چرا |
| `todo.md` | لیست امتحان صاحب پروژه و تصمیم‌های باز |
| `docs/API.md` | بخش ۱ب: چهار آدرس تازه |
| `docs/rahnama-modir.md` | معنی نشان‌های تازه‌ی کارت برای مدیر |
| `.env.example` | `CATALOG_*` (اختیاری، با پیش‌فرض) |

## حذف شده (۲)

| فایل | دلیل |
|---|---|
| `public/build/assets/app-BjOk3TJL.css` | نسخه‌ی قبلی CSS ساخته‌شده؛ جایش `app-DG1wK9iy.css` |
| `public/build/assets/app-D_L79wkg.js` | نسخه‌ی قبلی JS ساخته‌شده؛ جایش `app-DeFDrKul.js` |

## امتحان روی لپتاپ
1. `git fetch origin` و `git checkout bazarak-alibaba-ui-improvements`
2. `php artisan view:clear` (migration لازم نیست؛ `npm run build` هم لازم نیست چون `public/build` در شاخه هست)
3. `php artisan serve` ← `http://127.0.0.1:8000`
4. برگشت به حالت قبل: `git checkout main` و `php artisan view:clear`
