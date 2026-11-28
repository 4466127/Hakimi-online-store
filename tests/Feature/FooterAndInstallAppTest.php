<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Pages\ManageStoreSettings;
use App\Models\Category;
use App\Models\Page;
use App\Models\User;
use App\Services\Settings;
use Database\Seeders\CatalogAttributeSeeder;
use Database\Seeders\CatalogTaxonomySeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\BuildsOrders;
use Tests\TestCase;

/**
 * پاورقی به الگوی دیجی‌کالا، «افزودن بازارک به صفحه‌ی موبایل» (اپ وب) و زیردسته‌های برند (۷ قوس ۱۴۰۵).
 */
class FooterAndInstallAppTest extends TestCase
{
    use BuildsOrders;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedOrderBasics();
        app(Settings::class)->set('store.is_open', true);
    }

    public function test_footer_has_back_to_top_columns_and_only_true_features(): void
    {
        app(Settings::class)->setMany(['store.phone' => '0700111222', 'store.whatsapp' => null, 'delivery.pickup_enabled' => false]);

        $this->get('/')
            ->assertOk()
            ->assertSee(__('store.footer.back_to_top'))
            ->assertSee(__('store.footer.groups.about'))
            ->assertSee(__('store.footer.groups.service'))
            ->assertSee(__('store.footer.support_phone'))
            ->assertSee(__('store.footer.features.delivery', ['provinces' => 'کابل']))
            ->assertSee(__('store.footer.features.cod'))
            ->assertSee(__('store.footer.features.guest'))
            // واتساپ و تحویل حضوری خاموش است ← گفته نمی‌شود
            ->assertDontSee(__('store.footer.features.whatsapp'))
            ->assertDontSee(__('store.footer.features.pickup'))
            ->assertSee(route('seller.commissions'), false)
            ->assertSee(route('order.track'), false);
    }

    public function test_pages_sit_in_their_footer_column_and_hidden_drafts_are_not_listed(): void
    {
        // migration سه پیش‌نویس «راهنمای خرید» را خاموش ساخته است (صاحب پروژه می‌خواند و روشن می‌کند)
        $drafts = Page::query()->where('footer_group', 'guide')->pluck('is_active', 'slug')->all();
        $this->assertSame(['how-to-order' => false, 'delivery' => false, 'payment-methods' => false], $drafts);
        $this->seed(PageSeeder::class);
        $this->assertSame('about', Page::query()->where('slug', 'about')->value('footer_group'));
        $this->assertSame('service', Page::query()->where('slug', 'privacy')->value('footer_group'));

        Page::query()->create(['slug' => 'guide-test', 'title' => ['fa' => 'راهنمای آزمایشی'], 'body' => ['fa' => '<p>قدم‌ها</p>'],
            'is_active' => true, 'show_in_footer' => true, 'footer_group' => 'guide', 'position' => 10]);
        Page::query()->create(['slug' => 'draft-test', 'title' => ['fa' => 'پیش‌نویس پرداخت'], 'body' => ['fa' => '<p>متن</p>'],
            'is_active' => false, 'show_in_footer' => true, 'footer_group' => 'guide', 'position' => 20]);

        $this->get('/')
            ->assertOk()
            ->assertSee(__('store.footer.groups.guide'))
            ->assertSee('راهنمای آزمایشی')
            ->assertDontSee('پیش‌نویس پرداخت')
            ->assertDontSee('نحوه‌ی ثبت سفارش');
    }

    public function test_social_links_and_support_hours_come_from_the_panel(): void
    {
        $this->get('/')->assertDontSee(__('store.footer.follow'));

        $this->actingAs(User::factory()->owner()->create());
        Livewire::test(ManageStoreSettings::class)
            ->fillForm(['instagram' => 'http://instagram.com/bazarak'])
            ->call('save')
            ->assertHasFormErrors(['instagram']);

        Livewire::test(ManageStoreSettings::class)
            ->fillForm(['instagram' => 'https://instagram.com/bazarak', 'support_hours' => 'هر روز ۸ صبح تا ۸ شب'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('https://instagram.com/bazarak', app(Settings::class)->get('social.instagram'));
        $this->get('/')
            ->assertSee(__('store.footer.follow'))
            ->assertSee('https://instagram.com/bazarak', false)
            ->assertSee('هر روز ۸ صبح تا ۸ شب');
    }

    public function test_install_app_button_card_and_offline_files_are_there(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('installApp(', false)
            ->assertSee(__('store.app.title'))
            ->assertSee(__('store.app.band_title'))
            ->assertSee(__('store.app.help_title'));

        // فایل‌های اپ وب: manifest، service worker و صفحه‌ی بی‌انترنت
        $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertContains('512x512', array_column($manifest['icons'], 'sizes'));
        $this->assertStringContainsString("request.mode !== 'navigate'", (string) file_get_contents(public_path('sw.js')));
        $this->assertStringContainsString('انترنت وصل نیست', (string) file_get_contents(public_path('offline.html')));
    }

    public function test_brand_subcategories_are_added_once_and_a_trashed_one_is_not_recreated(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(CatalogAttributeSeeder::class);
        $this->seed(CatalogTaxonomySeeder::class);

        $dell = Category::query()->where('slug', 'dell-laptops')->sole();
        $this->assertSame('laptops', $dell->parent?->slug);
        $this->assertSame(2, $dell->depth);
        $this->assertSame('tablets', Category::query()->where('slug', 'samsung-tablets')->sole()->parent?->slug);
        // مشخصه‌های لپتاپ (مثلاً RAM) به ارث می‌رسد
        $this->assertContains('ram', $dell->effectiveAttributes()->pluck('code')->all());

        // صاحب پروژه یکی را پاک کرد؛ اجرای دوباره (migration) آن را برنمی‌گرداند و تکراری نمی‌سازد
        Category::query()->where('slug', 'acer-laptops')->sole()->delete();
        $count = Category::withTrashed()->count();
        CatalogTaxonomySeeder::addSubcategories(CatalogTaxonomySeeder::BRAND_SUBCATEGORIES);
        $this->assertSame($count, Category::withTrashed()->count());
        $this->assertNull(Category::query()->where('slug', 'acer-laptops')->first());
    }
}
