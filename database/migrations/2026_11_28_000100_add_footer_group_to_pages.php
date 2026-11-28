<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * پاورقی تازه به الگوی دیجی‌کالا (۷ قوس ۱۴۰۵): صفحه‌های ثابت در سه ستون پاورقی می‌نشینند.
 *
 * - ستون تازه‌ی `footer_group`: `about` (با بازارک)، `service` (خدمات مشتریان)، `guide` (راهنمای خرید).
 * - «درباره‌ی ما» و «تماس با ما» ← about؛ بقیه‌ی صفحه‌های موجود ← service (پیش‌فرض).
 * - سه صفحه‌ی «راهنمای خرید» با **پیش‌نویس** ساخته می‌شود، ولی **خاموش**: صاحب پروژه متن را در پنل
 *   می‌خواند، اگر لازم بود عوض می‌کند و روشن می‌کند. صفحه‌ای که همین آدرس را دارد دست نمی‌خورد.
 * - هیچ داده‌ای پاک یا بازنویسی نمی‌شود.
 */
return new class extends Migration
{
    private const DRAFTS = [
        ['how-to-order', 'نحوه‌ی ثبت سفارش', 10,
            '<p>خرید از بازارک چند قدم ساده است:</p>'
            .'<ol><li>جنس مورد نظر را از «دسته‌ها» یا جستجو پیدا کنید.</li>'
            .'<li>اگر جنس سایز یا رنگ دارد، انتخاب کنید و «افزودن به سبد» را بزنید.</li>'
            .'<li>در «سبد» تعداد را ببینید و «ادامه‌ی خرید و ثبت سفارش» را بزنید.</li>'
            .'<li>نام و شماره‌ی موبایل خود را بنویسید. ثبت‌نام لازم نیست؛ اگر حساب دارید وارد شوید تا آدرس شما بار بعد خودش پر شود.</li>'
            .'<li>روش تحویل (درِ خانه یا گرفتن حضوری) و روز تحویل را انتخاب کنید.</li>'
            .'<li>روش پرداخت را انتخاب کنید و «ثبت سفارش» را بزنید.</li></ol>'
            .'<p>بعد از ثبت، شماره‌ی سفارش و <strong>کد تحویل</strong> را می‌بینید. همکاران ما برای تأیید سفارش با شما تماس می‌گیرند. هنگام گرفتن جنس، کد تحویل را به تحویل‌دهنده بگویید.</p>'
            .'<p>وضعیت سفارش را هر وقت خواستید در «پیگیری سفارش» با شماره‌ی سفارش و موبایل ببینید.</p>'],
        ['delivery', 'روش‌های تحویل', 20,
            '<p><strong>تحویل درِ خانه:</strong> فعلاً فقط در جاهایی که در صفحه‌ی تسویه نشان داده می‌شود (حالا کابل). روز تحویل را خودتان انتخاب می‌کنید. کرایه به روز تحویل و وزن بسته بستگی دارد و پیش از ثبت سفارش دقیق نشان داده می‌شود.</p>'
            .'<p><strong>گرفتن حضوری:</strong> جنس را بی کرایه از دفتر ما می‌گیرید. آدرس و ساعت کار در صفحه‌ی تسویه نوشته است.</p>'
            .'<p>برای ولایت‌های دیگر کار می‌کنیم و به‌زودی اعلان می‌شود.</p>'],
        ['payment-methods', 'روش‌های پرداخت', 30,
            '<p><strong>پرداخت هنگام تحویل:</strong> پول را وقتی جنس را گرفتید، نقد به تحویل‌دهنده می‌دهید و رسید می‌گیرید.</p>'
            .'<p><strong>پرداخت نقد در دفتر:</strong> وقتی جنس را حضوری می‌گیرید.</p>'
            .'<p><strong>پرداخت آنلاین با حساب‌پی:</strong> به‌زودی.</p>'
            .'<p>کد تحویل را فقط هنگام گرفتن جنس بگویید؛ هیچ‌وقت آن را در تلفن به کسی نگویید.</p>'],
    ];

    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('footer_group', 10)->default('service')->after('show_in_footer');   // about | service | guide
        });

        DB::table('pages')->whereIn('slug', ['about', 'contact'])->update(['footer_group' => 'about']);

        $now = now();
        foreach (self::DRAFTS as [$slug, $title, $position, $body]) {
            if (DB::table('pages')->where('slug', $slug)->exists()) {
                continue;
            }
            DB::table('pages')->insert([
                'slug' => $slug,
                'title' => json_encode(['fa' => $title], JSON_UNESCAPED_UNICODE),
                'body' => json_encode(['fa' => $body], JSON_UNESCAPED_UNICODE),
                'is_active' => false,          // پیش‌نویس: صاحب پروژه می‌خواند و روشن می‌کند
                'show_in_footer' => true,
                'footer_group' => 'guide',
                'position' => $position,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Cache::forget('pages.footer');
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn('footer_group');
        });
        Cache::forget('pages.footer');
    }
};
