<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\StatusRecorded;
use App\Services\Notifications\StatusNotifier;
use Throwable;

/**
 * از هر تغییر وضعیت، پیام درون سایت برای مشتری و فروشنده‌ی مربوط می‌سازد (`StatusNotifier`).
 *
 * خطای ساختن پیام هرگز نباید سفارش یا پرداخت را خراب کند (کار اصلی قبلاً commit شده)؛ فقط گزارش می‌شود.
 * همزمان (sync) اجرا می‌شود تا بی worker صف هم کار کند؛ کار سبک است (یکی دو INSERT).
 */
class SendStatusNotifications
{
    public function __construct(private readonly StatusNotifier $notifier) {}

    public function handle(StatusRecorded $event): void
    {
        try {
            $this->notifier->handle($event->history);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
