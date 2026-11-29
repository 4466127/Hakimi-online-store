<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Notifications\InAppMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * صفحه‌ی «پیام‌ها» در حساب مشتری (و فروشنده؛ ۸ قوس ۱۴۰۵).
 *
 * **جداسازی:** هر کار فقط از `$customer->notifications()` می‌گذرد؛ پیام کس دیگری با شناسه‌اش هم
 * پیدا نمی‌شود (۴۰۴). باز کردن پیام فقط به آدرس داخلی سایت می‌رود (`InAppMessage::safeUrl`).
 */
class NotificationController extends Controller
{
    public const FILTERS = ['all', 'unread', 'orders', 'seller'];

    public function index(Request $request): View
    {
        $customer = $this->customer($request);
        $filter = in_array($request->query('filter'), self::FILTERS, true) ? (string) $request->query('filter') : 'all';

        $query = $customer->notifications();
        match ($filter) {
            'unread' => $query->whereNull('read_at'),
            'orders' => $query->where(fn (Builder $q) => $q->where('data->kind', 'order')->orWhere('data->kind', 'payment')),
            'seller' => $query->where(fn (Builder $q) => $q->where('data->kind', 'seller')->orWhere('data->kind', 'announcement')),
            default => null,
        };

        return view('storefront.account.notifications', [
            'notifications' => $query->paginate(15)->withQueryString(),
            'filter' => $filter,
            'unreadCount' => $customer->unreadNotifications()->count(),
            'isSeller' => $customer->seller()->exists(),
        ]);
    }

    /** باز کردن پیام: خوانده می‌شود و به سفارش یا صفحه‌ی مربوط می‌رود. */
    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $this->customer($request)->notifications()->findOrFail($id);
        $notification->markAsRead();

        $url = InAppMessage::safeUrl($notification->data['url'] ?? null);

        return $url !== null ? redirect()->to($url) : redirect()->route('account.notifications');
    }

    public function read(Request $request, string $id): RedirectResponse
    {
        $this->customer($request)->notifications()->findOrFail($id)->markAsRead();

        return back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $this->customer($request)->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', __('notifications.all_read'));
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $this->customer($request)->notifications()->findOrFail($id)->delete();

        return back()->with('status', __('notifications.deleted'));
    }

    public function clear(Request $request): RedirectResponse
    {
        $this->customer($request)->notifications()->delete();

        return redirect()->route('account.notifications')->with('status', __('notifications.cleared'));
    }

    private function customer(Request $request): Customer
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        return $customer;
    }
}
