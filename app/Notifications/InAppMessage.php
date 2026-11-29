<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Channels\InAppChannel;
use Illuminate\Notifications\Notification;

/**
 * یک پیام درون سایت (زنگوله‌ی سربرگ و صفحه‌ی «پیام‌ها»). فقط کانال database (بی ایمیل و پیامک).
 *
 * - kind: گروه برای فیلتر و آیکون: order (سفارش من)، payment (پرداخت)، seller (فروش من)، announcement (پیام بازارک)
 * - url: فقط آدرس **داخلی** سایت (با / شروع)؛ کنترلر هم دوباره بررسی می‌کند (جلوی فرستادن به سایت بیرونی)
 * - dedupKey: هر رویداد برای هر گیرنده یک بار (InAppChannel)
 *
 * متن هنگام ساختن از فایل ترجمه (`lang/fa/notifications.php`) ساخته و ذخیره می‌شود.
 */
class InAppMessage extends Notification
{
    public const KINDS = ['order', 'payment', 'seller', 'announcement'];

    public function __construct(
        public readonly string $kind,
        public readonly string $title,
        public readonly string $body,
        public readonly ?string $url = null,
        private readonly ?string $key = null,
    ) {}

    /** @return list<class-string> */
    public function via(object $notifiable): array
    {
        return [InAppChannel::class];
    }

    public function dedupKey(): ?string
    {
        return $this->key;
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'title' => $this->title,
            'body' => $this->body,
            'url' => self::safeUrl($this->url),
        ];
    }

    /** فقط مسیر داخلی («/order/…»)؛ هر چیز دیگر (http://…، //سایت‌دیگر) ← null. */
    public static function safeUrl(?string $url): ?string
    {
        if ($url === null || $url === '' || ! str_starts_with($url, '/') || str_starts_with($url, '//') || str_contains($url, '\\')) {
            return null;
        }

        return $url;
    }
}
