<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\OrderStatusHistory;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * یک ردیف تازه در `order_status_history` (سفارش، سفارش فروشنده یا پرداخت وضعیت تازه گرفت).
 *
 * همه‌ی گذارهای وضعیت (CheckoutService، OrderStateMachine، PaymentStateMachine، OnlinePaymentService)
 * از قبل این ردیف را می‌نویسند؛ پس پیام‌ها بی دست زدن به روند سفارش و پرداخت از همین یک نقطه
 * ساخته می‌شود. **بعد از commit** فرستاده می‌شود: اگر transaction برگشت خورد، پیامی هم نیست.
 */
class StatusRecorded implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly OrderStatusHistory $history) {}
}
