<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\SellerOrder;
use App\Notifications\InAppMessage;
use App\Support\Money;
use App\Support\Num;

/**
 * از یک ردیف تاریخچه‌ی وضعیت، پیام درون سایت می‌سازد (۸ قوس ۱۴۰۵).
 *
 * گیرنده‌ها و جداسازی:
 *   - **مشتری** فقط پیام سفارش و پرداخت خودش (`orders.customer_id`؛ مهمان بی حساب پیام ندارد).
 *   - **فروشنده** (حساب مشتری‌ای که فروشنده است) فقط پیام «سفارش فروشنده»ی خودش (`seller_orders.seller_id`)
 *     با نام و تعداد **اجناس خودش**؛ نام، تلفن و آدرس خریدار در پیام فروشنده نیست.
 *   - جنس خود بازارک (`seller_id` خالی) پیام فروشنده ندارد.
 *
 * بی‌تکرار: کلید `order.{id}.{event}`، `seller_order.{id}.{event}`، `payment.{id}.{status}` (InAppChannel).
 */
class StatusNotifier
{
    /** رویدادهای سفارش که مشتری پیام می‌گیرد (placed = ثبت سفارش) */
    private const ORDER_EVENTS = ['placed', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'returned'];

    /** رویدادهای سفارش فروشنده که فروشنده پیام می‌گیرد (new = سفارش تازه؛ confirmed = کار لازم دارد) */
    private const SELLER_EVENTS = ['new', 'confirmed', 'shipped', 'delivered', 'cancelled', 'returned'];

    /** پرداخت ناموفقی که پیام جدا نمی‌خواهد: لغو سفارش (پیام لغو کافی است) و «نقد می‌دهم» خود مشتری */
    private const SILENT_FAILURES = ['cancelled', 'switched_to_cash'];

    public function handle(OrderStatusHistory $history): void
    {
        match ($history->subject_type) {
            'order' => $this->order($history),
            'seller_order' => $this->sellerOrder($history),
            'payment' => $this->payment($history),
            default => null,
        };
    }

    private function order(OrderStatusHistory $history): void
    {
        $order = Order::query()->find($history->subject_id);
        $customer = $this->customerOf($order);
        $event = $history->from_status === null ? 'placed' : $history->to_status;
        if ($order === null || $customer === null || ! in_array($event, self::ORDER_EVENTS, true)) {
            return;
        }

        $params = [
            'number' => Num::toFa((string) $order->number),
            'reason' => trim((string) $history->note) !== '' ? (string) $history->note : (string) __('notifications.no_reason'),
        ];

        $customer->notify(new InAppMessage(
            kind: 'order',
            title: (string) __("notifications.order.{$event}.title", $params),
            body: (string) __("notifications.order.{$event}.body", $params),
            url: route('order.show', ['uuid' => $order->uuid], false),
            key: "order.{$order->id}.{$event}",
        ));
    }

    private function sellerOrder(OrderStatusHistory $history): void
    {
        $so = SellerOrder::query()->with(['seller.customer', 'items', 'order'])->find($history->subject_id);
        $seller = $so?->seller;
        $customer = $seller?->customer;
        $event = $history->from_status === null ? 'new' : $history->to_status;
        if ($so === null || $customer === null || ! in_array($event, self::SELLER_EVENTS, true)) {
            return;
        }

        $params = [
            'number' => Num::toFa((string) $so->number),
            'items' => $this->itemsText($so),
            'reason' => trim((string) $history->note) !== '' ? (string) $history->note : (string) __('notifications.no_reason'),
        ];

        $customer->notify(new InAppMessage(
            kind: 'seller',
            title: (string) __("notifications.seller.{$event}.title", $params),
            body: (string) __("notifications.seller.{$event}.body", $params),
            url: route('seller.onboarding', [], false),
            key: "seller_order.{$so->id}.{$event}",
        ));
    }

    private function payment(OrderStatusHistory $history): void
    {
        if ($history->from_status === null) {
            return;   // ساخته شدن پرداخت همراه ثبت سفارش است؛ پیام «سفارش ثبت شد» کافی است
        }

        $payment = Payment::query()->with('order')->find($history->subject_id);
        $order = $payment?->order;
        $customer = $this->customerOf($order);
        if ($payment === null || $order === null || $customer === null) {
            return;
        }

        $event = match ($history->to_status) {
            Payment::PAID => 'paid',
            Payment::FAILED => in_array((string) $history->note, self::SILENT_FAILURES, true) || $payment->failed_reason === 'cancelled'
                ? null
                : ($this->isOnline($payment) ? 'failed_online' : 'failed'),
            Payment::REFUNDED, Payment::PARTIALLY_REFUNDED => 'refunded',
            default => null,
        };
        if ($event === null) {
            return;
        }

        $params = [
            'number' => Num::toFa((string) $order->number),
            'amount' => Money::format($payment->amount_received ?? $payment->amount),
            'receipt' => Num::toFa((string) ($payment->receipt_number ?? '—')),
        ];

        $customer->notify(new InAppMessage(
            kind: 'payment',
            title: (string) __("notifications.payment.{$event}.title", $params),
            body: (string) __("notifications.payment.{$event}.body", $params),
            url: route('order.show', ['uuid' => $order->uuid], false),
            key: "payment.{$payment->id}.{$history->to_status}",
        ));
    }

    private function customerOf(?Order $order): ?Customer
    {
        return $order?->customer_id === null ? null : Customer::query()->find($order->customer_id);
    }

    private function isOnline(Payment $payment): bool
    {
        return PaymentMethod::query()->where('code', $payment->method_code)->value('type') === 'gateway';
    }

    /** «۲ × بوت چرمی، ۱ × بکس مکتب» (حداکثر سه جنس، بقیه «و …») */
    private function itemsText(SellerOrder $so): string
    {
        $items = $so->items->filter(fn (OrderItem $item) => $item->qty > 0)->values();
        $text = $items->take(3)
            ->map(fn (OrderItem $item) => Num::toFa((string) $item->qty).' × '.$item->product_name)
            ->implode('، ');

        return $items->count() > 3 ? $text.' '.__('notifications.and_more') : $text;
    }
}
