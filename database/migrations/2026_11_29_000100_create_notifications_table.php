<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * پیام‌های درون سایت (۸ قوس ۱۴۰۵، خواست صاحب پروژه، الگوی زنگوله‌ی دیجی‌کالا).
 *
 * جدول استاندارد Laravel Notifications (کانال database) به‌اضافه‌ی `dedup_key`:
 * هر رویداد (مثلاً «سفارش ۱۲ ارسال شد»، «پرداخت ۵ تأیید شد») برای هر گیرنده فقط **یک بار** ثبت
 * می‌شود، حتی اگر webhook درگاه یا یک کار دو بار اجرا شود (Index یکتا؛ `InAppChannel`).
 * بی ایمیل و بی پیامک؛ فقط داخل سایت.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->string('dedup_key', 120)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['notifiable_type', 'notifiable_id', 'dedup_key'], 'notifications_dedup_unique');
            $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'notifications_unread_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
