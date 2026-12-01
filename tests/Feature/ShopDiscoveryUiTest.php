<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\SellerStatus;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Services\Catalog\ListingChips;
use App\Services\Catalog\PricingService;
use App\Services\Catalog\ProductCatalog;
use App\Services\Catalog\ProductService;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsOrders;
use Tests\TestCase;

/**
 * ظاهر و کشف اجناس به الگوی علی‌بابا (۱۰ قوس ۱۴۰۵): بازه‌ی قیمت از نوع‌های قابل خرید، نشان‌های واقعی
 * (پرفروش، تازه، فروشنده‌ی تأییدشده)، نگاه سریع، کارت‌های علاقه‌مندی/بازدید اخیر، پیشنهاد جستجو،
 * فیلتر «تخفیف‌دار»، چیپ فیلترها و بازه‌های قیمت. هیچ عدد ساختگی.
 */
class ShopDiscoveryUiTest extends TestCase
{
    use BuildsOrders, RefreshDatabase;

    private Category $root;

    private Category $leaf;

    /** @var list<int> */
    private array $sizes = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = Category::factory()->create(['slug' => 'ui-root', 'name' => ['fa' => 'پوشاک']]);
        $this->leaf = Category::factory()->childOf($this->root)->create(['slug' => 'ui-jackets', 'name' => ['fa' => 'جاکت زمستانی']]);

        $size = Attribute::factory()->create(['code' => 'size', 'name' => ['fa' => 'سایز'], 'is_variant' => true, 'is_filterable' => true]);
        foreach (['S', 'M', 'L'] as $i => $v) {
            $this->sizes[] = $size->options()->create(['slug' => strtolower($v), 'value' => ['fa' => $v], 'position' => $i])->id;
        }
        $this->root->catalogAttributes()->attach($size->id, ['is_required' => false, 'position' => 1]);
    }

    /**
     * @param  list<array<string, mixed>>  $variants
     * @param  array<string, mixed>  $extra
     */
    private function product(string $name, array $variants, array $extra = []): Product
    {
        foreach ($variants as $i => &$variant) {
            if (count($variants) > 1) {
                $variant['option_ids'] = [$this->sizes[$i]];
            }
        }
        unset($variant);

        return app(ProductService::class)->save(null, $extra + [
            'category_id' => $this->leaf->id,
            'name' => ['fa' => $name],
            'status' => 'active',
            'variants' => $variants,
        ]);
    }

    // ── بازه‌ی قیمت ─────────────────────────────────────────────

    public function test_price_range_uses_only_purchasable_variants(): void
    {
        // ارزان‌ترین نوع ناموجود است: بازه از ۱۲۰۰ شروع می‌شود، نه ۹۰۰
        $product = $this->product('جاکت پشمی', [
            ['price' => 900, 'stock_qty' => 0],
            ['price' => 1200, 'stock_qty' => 3],
            ['price' => 2500, 'stock_qty' => 1],
        ]);
        $loaded = app(ProductCatalog::class)->forCards(Product::query()->whereKey($product->id))->first();

        $price = app(PricingService::class)->forProduct($loaded);
        $this->assertTrue($price->isRange);
        $this->assertSame('1200.00', $price->price);
        $this->assertSame('2500.00', $price->maxPrice);

        $this->get('/category/ui-jackets')->assertOk()
            ->assertSee(Money::formatRange('1200', '2500'))
            ->assertDontSee(Money::formatRange('900', '2500'));
    }

    public function test_single_price_product_shows_exact_price_and_old_price(): void
    {
        $this->product('جاکت ساده', [['price' => 1500, 'compare_at_price' => 2000, 'stock_qty' => 2]]);

        $this->get('/category/ui-jackets')->assertOk()
            ->assertSee(Money::format('1500'))
            ->assertSee(Money::format('2000'))                     // قیمت قبلی خط‌خورده
            ->assertSee(__('store.product.discount_badge', ['percent' => '۲۵']))
            ->assertDontSee(' – ');                                // بازه نیست
    }

    public function test_range_product_shows_up_to_discount_and_no_struck_range(): void
    {
        $this->product('جاکت دو نوع', [
            ['price' => 1000, 'compare_at_price' => 1250, 'stock_qty' => 2],   // ٪۲۰
            ['price' => 1800, 'stock_qty' => 2],
        ]);

        $this->get('/category/ui-jackets')->assertOk()
            ->assertSee(Money::formatRange('1000', '1800'))
            ->assertSee(__('store.card.up_to', ['percent' => '۲۰']));
    }

    public function test_all_variants_out_of_stock_still_shows_their_real_price(): void
    {
        $product = $this->product('جاکت تمام‌شده', [['price' => 700, 'stock_qty' => 0], ['price' => 800, 'stock_qty' => 0]]);
        $loaded = app(ProductCatalog::class)->forCards(Product::query()->whereKey($product->id))->first();

        $price = app(PricingService::class)->forProduct($loaded);
        $this->assertSame('700.00', $price->price);
        $this->assertSame('800.00', $price->maxPrice);
        $this->get('/category/ui-jackets')->assertSee(__('store.product.out_of_stock'));
    }

    public function test_money_format_range(): void
    {
        $this->assertSame(Money::format('1200'), Money::formatRange('1200', '1200'));
        $this->assertSame(Money::format('1200'), Money::formatRange('1200', null));
        $this->assertStringContainsString('۱٬۲۰۰ – ۲٬۵۰۰', Money::formatRange('1200', '2500'));
        $this->assertSame(1, substr_count(Money::formatRange('1200', '2500'), trim(str_replace('۱٬۲۰۰', '', Money::format('1200')))));
    }

    public function test_product_page_shows_variant_range_and_exact_price_of_default_variant(): void
    {
        $product = $this->product('جاکت سه سایز', [
            ['price' => 1200, 'stock_qty' => 3, 'is_default' => true],
            ['price' => 1500, 'stock_qty' => 3],
        ]);

        $this->get($product->url())->assertOk()
            ->assertSee(__('store.product.price_range', ['range' => Money::formatRange('1200', '1500')]))
            ->assertSee(Money::format('1200'))
            ->assertSee('$store.recent.add('.$product->id.')', false)
            ->assertSee('$store.wishlist.toggle('.$product->id.')', false);
    }

    // ── نشان‌های واقعی ──────────────────────────────────────────

    public function test_bestseller_badge_and_sold_count_come_from_real_orders_only(): void
    {
        config(['store.catalog.bestseller_min_sold' => 5, 'store.catalog.show_sold_min' => 3]);
        $this->seedOrderBasics();
        $variant = $this->sellableVariant(null, $this->leaf, ['stock_qty' => '50']);

        // سفارش منتظر تأیید هنوز فروش نیست
        $pending = $this->placeOrder([[$variant, 4]]);
        $this->get('/category/ui-jackets')->assertDontSee('data-badge="bestseller"', false)
            ->assertDontSee(__('store.card.sold', ['n' => '۴']));

        // تحویل‌شده فروش است؛ لغوشده نه؛ خط لغوشده کم می‌شود
        DB::table('orders')->where('id', $pending->id)->update(['status' => Order::STATUS_DELIVERED]);
        $second = $this->placeOrder([[$variant, 3]]);
        DB::table('orders')->where('id', $second->id)->update(['status' => Order::STATUS_CONFIRMED]);
        DB::table('order_items')->where('order_id', $second->id)->update(['qty_cancelled' => 1]);
        $cancelled = $this->placeOrder([[$variant, 9]]);
        DB::table('orders')->where('id', $cancelled->id)->update(['status' => Order::STATUS_CANCELLED]);

        $this->get('/category/ui-jackets')->assertOk()
            ->assertSee('data-badge="bestseller"', false)
            ->assertSee(__('store.card.sold', ['n' => '۶']));      // ۴ + (۳ − ۱)، بی ۹ لغوشده
    }

    public function test_popular_sort_follows_real_sales(): void
    {
        $this->seedOrderBasics();
        $quiet = $this->sellableVariant(null, $this->leaf, ['stock_qty' => '20']);
        $quiet->product->update(['name' => ['fa' => 'جاکت کم‌فروش']]);
        $hot = $this->sellableVariant(null, $this->leaf, ['stock_qty' => '20']);
        $hot->product->update(['name' => ['fa' => 'جاکت پرفروش']]);
        DB::table('products')->where('id', $quiet->product_id)->update(['views_count' => 500]);

        $order = $this->placeOrder([[$hot, 3]]);
        DB::table('orders')->where('id', $order->id)->update(['status' => Order::STATUS_DELIVERED]);

        $this->get('/category/ui-jackets?sort=popular')->assertOk()->assertSeeInOrder(['جاکت پرفروش', 'جاکت کم‌فروش']);
    }

    public function test_new_badge_only_for_recently_published_products(): void
    {
        $this->product('جاکت تازه', [['price' => 1000, 'stock_qty' => 1]]);
        $old = $this->product('جاکت قدیمی', [['price' => 1000, 'stock_qty' => 1]]);
        $old->forceFill(['published_at' => now()->subDays(60)])->saveQuietly();

        $html = $this->get('/category/ui-jackets')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'data-badge="new"'));
    }

    public function test_verified_badge_only_for_approved_sellers_and_own_store_label(): void
    {
        $seller = Seller::factory()->status(SellerStatus::Approved)->create(['store_name' => 'دکان مزار']);
        $seller->forceFill(['approved_at' => now()])->save();
        $this->product('جاکت فروشنده', [['price' => 1000, 'stock_qty' => 1]], ['seller_id' => $seller->id]);

        $this->get('/category/ui-jackets')->assertOk()
            ->assertSee('دکان مزار')
            ->assertSee('data-badge="verified"', false);

        // فروشنده‌ی تأییدشده بی تاریخ تأیید: نشان نمی‌گیرد
        $seller->forceFill(['approved_at' => null])->save();
        $this->get('/category/ui-jackets')->assertSee('دکان مزار')->assertDontSee('data-badge="verified"', false);

        // جنس خود بازارک «تأییدشده» نمی‌گیرد، نام بازارک می‌آید
        Product::query()->update(['seller_id' => null]);
        $this->get('/category/ui-jackets')->assertDontSee('data-badge="verified"', false)
            ->assertSee(__('store.card.own_help'));
    }

    public function test_cards_show_no_ratings_without_review_data(): void
    {
        $this->product('جاکت بی نظر', [['price' => 1000, 'stock_qty' => 1]]);

        $this->get('/category/ui-jackets')->assertOk()->assertDontSee('ratingValue')->assertDontSee('★');
    }

    // ── نگاه سریع ───────────────────────────────────────────────

    public function test_quick_view_returns_fragment_with_picker_and_existing_cart_form(): void
    {
        $product = $this->product('جاکت نگاه سریع', [['price' => 1300, 'stock_qty' => 2], ['price' => 1600, 'stock_qty' => 2]]);

        $this->get('/quick/'.$product->slug)->assertOk()
            ->assertSee('productPicker(', false)
            ->assertSee('action="'.route('cart.add').'"', false)
            ->assertSee('name="variant_id"', false)
            ->assertSee('quick-view-title', false)
            ->assertSee(Money::format('1300'))
            ->assertSee(__('store.product.price_range', ['range' => Money::formatRange('1300', '1600')]))
            ->assertDontSee('<html', false);                         // تکه، نه صفحه‌ی کامل
    }

    public function test_quick_view_hides_unpublished_and_unknown_products(): void
    {
        $draft = $this->product('جاکت پیش‌نویس', [['price' => 1000, 'stock_qty' => 1]], ['status' => 'draft']);

        $this->get('/quick/'.$draft->slug)->assertNotFound();
        $this->get('/quick/no-such-product')->assertNotFound();

        $this->leaf->update(['is_active' => false]);
        $visibleOnceActive = $this->product('جاکت دسته‌ی خاموش', [['price' => 1000, 'stock_qty' => 1]]);
        $this->get('/quick/'.$visibleOnceActive->slug)->assertNotFound();
    }

    // ── کارت‌های علاقه‌مندی و بازدید اخیر ────────────────────────

    public function test_cards_endpoint_keeps_order_and_skips_hidden_or_bad_ids(): void
    {
        $a = $this->product('جاکت الف', [['price' => 1000, 'stock_qty' => 1]]);
        $b = $this->product('جاکت ب', [['price' => 1000, 'stock_qty' => 1]]);
        $hidden = $this->product('جاکت پنهان', [['price' => 1000, 'stock_qty' => 1]], ['status' => 'draft']);

        $response = $this->get('/products/cards?ids='.$b->id.','.$hidden->id.',abc,'.$a->id.',-3')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSeeInOrder(['جاکت ب', 'جاکت الف'])
            ->assertDontSee('جاکت پنهان');
        $this->assertSame(2, substr_count($response->getContent(), '<li'));

        $this->get('/products/cards?ids='.$a->id.','.$b->id.'&exclude='.$b->id)->assertSee('جاکت الف')->assertDontSee('جاکت ب');
        $this->assertSame('', trim($this->get('/products/cards')->assertOk()->getContent()));
        $this->assertSame('', trim($this->get('/products/cards?ids[]=1')->assertOk()->getContent()));
    }

    public function test_cards_endpoint_is_capped(): void
    {
        $ids = range(1, 60);
        $this->assertCount(0, app(ProductCatalog::class)->byIds($ids));   // هیچ‌کدام نیست، بی خطا

        $made = collect(range(1, 26))->map(fn ($n) => $this->product('جاکت '.$n, [['price' => 1000, 'stock_qty' => 1]])->id)->all();
        $this->assertCount(ProductCatalog::MAX_CARD_IDS, app(ProductCatalog::class)->byIds($made));
    }

    public function test_wishlist_page_renders_shell_without_indexing(): void
    {
        $this->get('/wishlist')->assertOk()
            ->assertSee(__('store.wishlist.title'))
            ->assertSee(__('store.wishlist.device_note'))
            ->assertSee('products\\/cards', false)                   // آدرس در cardRow (JSON)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    // ── پیشنهاد جستجو ───────────────────────────────────────────

    public function test_search_suggest_returns_products_and_categories_as_plain_data(): void
    {
        $this->product('جاکت چرمی <b>ویژه</b>', [['price' => 1200, 'stock_qty' => 1], ['price' => 1400, 'stock_qty' => 1]]);
        $this->product('جاکت پیش‌نویس', [['price' => 1000, 'stock_qty' => 1]], ['status' => 'draft']);

        $json = $this->getJson('/search/suggest?q=جاکت')->assertOk()
            ->assertJsonStructure(['products' => [['name', 'url', 'image', 'price']], 'categories', 'all'])
            ->json();

        $names = array_column($json['products'], 'name');
        $this->assertContains('جاکت چرمی <b>ویژه</b>', $names);              // متن خام؛ صفحه با x-text نشان می‌دهد
        $this->assertNotContains('جاکت پیش‌نویس', $names);
        $this->assertSame(Money::formatRange('1200', '1400'), $json['products'][0]['price']);
        $this->assertContains('جاکت زمستانی', array_column($json['categories'], 'name'));
        $this->assertStringContainsString('/search?q=', $json['all']);
    }

    public function test_search_suggest_ignores_too_short_queries(): void
    {
        $this->getJson('/search/suggest?q=ج')->assertOk()->assertExactJson(['products' => [], 'categories' => [], 'all' => null]);
        $this->getJson('/search/suggest?q[]=x')->assertOk()->assertJsonPath('products', []);
    }

    // ── فیلتر و چیپ‌ها ─────────────────────────────────────────

    public function test_on_sale_filter_shows_only_real_discounts(): void
    {
        $this->product('جاکت تخفیف‌دار', [['price' => 800, 'compare_at_price' => 1000, 'stock_qty' => 1]]);
        $this->product('جاکت بی تخفیف', [['price' => 900, 'stock_qty' => 1]]);

        $this->get('/category/ui-jackets?on_sale=1')->assertOk()
            ->assertSee('جاکت تخفیف‌دار')
            ->assertDontSee('جاکت بی تخفیف')
            ->assertSee(__('store.listing.chip_on_sale'))
            ->assertSee(__('store.listing.remove_filter', ['label' => __('store.listing.chip_on_sale')]));
    }

    public function test_active_filter_chips_remove_only_their_own_filter(): void
    {
        $this->product('جاکت S', [['price' => 1000, 'stock_qty' => 1], ['price' => 1100, 'stock_qty' => 1]]);
        $attributeId = Attribute::query()->where('code', 'size')->value('id');

        $html = $this->get('/category/ui-jackets?in_stock=1&f['.$attributeId.'][]='.$this->sizes[0])->assertOk()->getContent();

        // چیپ «فقط موجود» لینکی دارد که سایز را نگه می‌دارد و in_stock را برمی‌دارد
        $this->assertMatchesRegularExpression('#href="[^"]*f%5B'.$attributeId.'%5D%5B0%5D='.$this->sizes[0].'[^"]*" aria-label="'.preg_quote(__('store.listing.remove_filter', ['label' => __('store.listing.chip_in_stock')]), '#').'"#u', $html);
        $this->assertStringContainsString('سایز: S', $html);
    }

    public function test_price_presets_are_built_from_the_real_min_and_max(): void
    {
        $presets = ListingChips::pricePresets('1000.00', '9000.00');
        $this->assertNotEmpty($presets);
        $this->assertNull($presets[0]['min']);
        $this->assertNull(end($presets)['max']);
        foreach ($presets as $preset) {
            foreach (['min', 'max'] as $edge) {
                if ($preset[$edge] !== null) {
                    $this->assertGreaterThan(1000, $preset[$edge]);
                    $this->assertLessThan(9000, $preset[$edge]);
                }
            }
        }

        $this->assertSame([], ListingChips::pricePresets('1000.00', '1000.00'));
        $this->assertSame([], ListingChips::pricePresets(null, null));
    }

    // ── صفحه‌ی اصلی ─────────────────────────────────────────────

    public function test_home_deals_panel_lists_real_discounts_without_repeating_featured(): void
    {
        $this->product('جاکت ویژه‌ی تخفیف‌دار', [['price' => 800, 'compare_at_price' => 1000, 'stock_qty' => 1]], ['is_featured' => true]);
        $this->product('جاکت فقط تخفیف‌دار', [['price' => 700, 'compare_at_price' => 1000, 'stock_qty' => 1]]);
        $this->product('جاکت معمولی', [['price' => 900, 'stock_qty' => 1]]);

        $html = $this->get('/')->assertOk()
            ->assertSee(__('store.home.deals_heading'))
            ->assertSee(route('search', ['on_sale' => 1]), false)
            ->getContent();

        foreach (['جاکت ویژه‌ی تخفیف‌دار', 'جاکت فقط تخفیف‌دار', 'جاکت معمولی'] as $name) {
            $this->assertSame(1, substr_count($html, $name.'</h3>'), $name.' یک بار در صفحه‌ی اصلی');
        }
    }
}
