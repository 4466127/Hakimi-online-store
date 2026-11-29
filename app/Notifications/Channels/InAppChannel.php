<?php

declare(strict_types=1);

namespace App\Notifications\Channels;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Notifications\Notification;

/**
 * کانال database خود Laravel، با یک فرق: پیامی که `dedupKey()` دارد برای هر گیرنده فقط یک بار ثبت
 * می‌شود. اول نگاه می‌کند؛ اگر دو درخواست همزمان رسید، Index یکتای دیتابیس دومی را رد می‌کند و
 * بی‌صدا نادیده گرفته می‌شود (webhook تکراری، دکمه‌ی دو بار زده‌شده، …).
 */
class InAppChannel extends DatabaseChannel
{
    public function send($notifiable, Notification $notification)
    {
        $key = method_exists($notification, 'dedupKey') ? $notification->dedupKey() : null;

        if ($key !== null && $notifiable->notifications()->where('dedup_key', $key)->exists()) {
            return null;
        }

        try {
            return $notifiable->routeNotificationFor('database', $notification)->create(
                $this->buildPayload($notifiable, $notification) + ['dedup_key' => $key],
            );
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }
}
