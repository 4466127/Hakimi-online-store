<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Events\StatusRecorded;
use App\Filament\Resources\Sellers\Pages\ListSellers;
use App\Filament\Resources\Sellers\Pages\ViewSeller;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Province;
use App\Models\Seller;
use App\Models\User;
use App\Notifications\InAppMessage;
use App\Services\Orders\OrderWorkflow;
use App\Services\Payments\CashCollection;
use App\Services\Payments\CashCollectionService;
use App\Support\Num;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use RuntimeException;
use Tests\Concerns\BuildsOrders;
use Tests\TestCase;

/**
 * پیام‌های درون سایت (۸ قوس ۱۴۰۵): مشتری و فروشنده فقط پیام خودشان را می‌گیرند، بی‌تکرار،
 * فقط بعد از commit؛ صفحه‌ی «پیام‌ها»، زنگوله و پیام مدیر به فروشندگان.
 */
class InAppNotificationTest extends TestCase
{
    use BuildsOrders;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedOrderBasics();
    }

    private function member(): Customer
    {
        return Customer::factory()->create(['name' => 'احمد حکیمی', 'phone' => '0700111222']);
    }

    private function staff(): User
    {
        return User::factory()->create(['role' => UserRole::Staff]);
    }

    /** @return array{0: Order, 1: Seller, 2: Customer} سفارش مشتری عضو با یک جنس بازارک و یک جنس فروشنده */
    private function memberOrderWithSeller(): array
    {
        $customer = $this->member();
        $seller = $this->approvedSeller();
        $order = $this->placeOrder([
            [$this->sellableVariant(null, null, ['price' => '500.00', 'stock_qty' => 5]), 1],
            [$this->sellableVariant($seller, null, ['price' => '800.00', 'stock_qty' => 5]), 2],
        ], ['customerId' => $customer->id]);

        return [$order, $seller, $customer];
    }

    /** @return list<string> عنوان پیام‌های یک گیرنده (تازه‌ترین اول) */
    private function titles(Customer $customer): array
    {
        return $customer->notifications()->get()->map(fn (DatabaseNotification $n) => $n->data['title'])->all();
    }

    public function test_member_gets_order_placed_and_seller_gets_only_own_items_without_buyer_details(): void
    {
        [$order, $seller, $customer] = $this->memberOrderWithSeller();
        $number = Num::toFa((string) $order->number);

        $placed = $customer->notifications()->sole();
        $this->assertSame('order', $placed->data['kind']);
        $this->assertSame(__('notifications.order.placed.title', ['number' => $number]), $placed->data['title']);
        $this->assertSame('/order/'.$order->uuid, $placed->data['url']);
        $this->assertSame("order.{$order->id}.placed", $placed->dedup_key);

        $sellerNote = $seller->customer->notifications()->sole();
        $this->assertSame('seller', $sellerNote->data['kind']);
        $this->assertStringContainsString('۲ ×', $sellerNote->data['body']);
        // نام و تلفن خریدار در پیام فروشنده نیست
        $this->assertStringNotContainsString('احمد', $sellerNote->data['title'].$sellerNote->data['body']);
        $this->assertStringNotContainsString('0700111222', $sellerNote->data['body']);

        // فروشنده‌ی دیگر و مهمان هیچ پیامی ندارند
        $this->assertSame(0, $this->approvedSeller()->customer->notifications()->count());
        $this->placeOrder([[$this->sellableVariant(null, null, ['price' => '300.00', 'stock_qty' => 5]), 1]]);
        $this->assertSame(2, DatabaseNotification::query()->count());
    }

    public function test_status_changes_notify_customer_and_seller_and_cancel_has_the_reason(): void
    {
        [$order, $seller, $customer] = $this->memberOrderWithSeller();
        $workflow = app(OrderWorkflow::class);

        $workflow->advance($order, Order::STATUS_CONFIRMED, $this->staff());
        $workflow->advance($order->refresh(), Order::STATUS_PROCESSING, $this->staff());
        $workflow->advance($order->refresh(), Order::STATUS_SHIPPED, $this->staff());

        $number = Num::toFa((string) $order->number);
        $this->assertContains(__('notifications.order.confirmed.title', ['number' => $number]), $this->titles($customer));
        $this->assertContains(__('notifications.order.shipped.title', ['number' => $number]), $this->titles($customer));
        $this->assertSame(4, $customer->notifications()->count());   // ثبت، تأیید، آماده‌سازی، ارسال

        // فروشنده: سفارش تازه، «آماده کنید» (کار لازم)، ارسال (آماده‌سازی داخلی پیام ندارد)
        $sellerTitles = $this->titles($seller->customer);
        $soNumber = Num::toFa((string) $order->sellerOrders()->where('seller_id', $seller->id)->value('number'));
        $this->assertContains(__('notifications.seller.confirmed.title', ['number' => $soNumber]), $sellerTitles);
        $this->assertCount(3, $sellerTitles);

        $workflow->cancel($order->refresh(), 'مشتری جواب نداد', $this->staff());
        $cancel = $customer->notifications()->get()->first(fn ($n) => str_contains($n->data['title'], 'لغو'));
        $this->assertNotNull($cancel);
        $this->assertStringContainsString('مشتری جواب نداد', $cancel->data['body']);
        // لغو، پرداخت منتظر را «ناموفق» می‌کند، ولی پیام جدا «پرداخت ناموفق» نمی‌سازد
        $this->assertSame(0, $customer->notifications()->where('data->kind', 'payment')->count());
        $this->assertSame(1, $seller->customer->notifications()->where('dedup_key', 'like', '%.cancelled')->count());
    }

    public function test_cash_payment_notifies_with_receipt_and_nothing_is_duplicated(): void
    {
        [$order, , $customer] = $this->memberOrderWithSeller();
        $payment = app(CashCollectionService::class)->collect($order, new CashCollection(
            deliveryCode: $order->delivery_code, amountReceived: $order->total,
        ), $this->staff());

        $paid = $customer->notifications()->where('data->kind', 'payment')->sole();
        $this->assertStringContainsString(Num::toFa((string) $payment->receipt_number), $paid->data['body']);
        $this->assertSame("payment.{$payment->id}.paid", $paid->dedup_key);

        // همان رویداد دوباره (مثلاً webhook تکراری) ← پیام دوم ساخته نمی‌شود
        $count = DatabaseNotification::query()->count();
        $customer->notify(new InAppMessage('payment', 'تکرار', 'تکرار', null, "payment.{$payment->id}.paid"));
        event(new StatusRecorded(OrderStatusHistory::query()->where('subject_type', 'payment')->where('to_status', 'paid')->sole()));
        $this->assertSame($count, DatabaseNotification::query()->count());
    }

    public function test_nothing_is_sent_when_the_transaction_rolls_back(): void
    {
        [$order, , $customer] = $this->memberOrderWithSeller();
        $before = DatabaseNotification::query()->count();

        try {
            DB::transaction(function () use ($order): void {
                app(OrderWorkflow::class)->advance($order, Order::STATUS_CONFIRMED, $this->staff());
                throw new RuntimeException('برگشت');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame($before, DatabaseNotification::query()->count());
        $this->assertSame(Order::STATUS_PENDING, $order->refresh()->status);
        $this->assertSame(1, $customer->notifications()->count());
    }

    public function test_notification_page_open_read_delete_and_clear(): void
    {
        [$order, , $customer] = $this->memberOrderWithSeller();
        app(OrderWorkflow::class)->advance($order, Order::STATUS_CONFIRMED, $this->staff());
        $this->assertSame(2, $customer->unreadNotifications()->count());

        $this->actingAs($customer, 'customer')->get(route('account.notifications'))
            ->assertOk()
            ->assertSee(__('notifications.order.confirmed.title', ['number' => Num::toFa((string) $order->number)]))
            ->assertSee(__('notifications.mark_all_read'));

        // زنگوله‌ی سربرگ شمار خوانده‌نشده‌ها را دارد
        $this->actingAs($customer, 'customer')->get('/')
            ->assertSee(__('notifications.bell_unread', ['count' => '۲']));

        // باز کردن ← خوانده و رفتن به صفحه‌ی سفارش
        $first = $customer->notifications()->where('dedup_key', "order.{$order->id}.placed")->sole();
        $this->actingAs($customer, 'customer')->get(route('account.notifications.open', ['id' => $first->id]))
            ->assertRedirect('/order/'.$order->uuid);
        $this->assertNotNull($first->fresh()->read_at);
        $this->assertSame(1, $customer->unreadNotifications()->count());

        // فیلتر «خوانده‌نشده»
        $this->actingAs($customer, 'customer')->get(route('account.notifications', ['filter' => 'unread']))
            ->assertOk()
            ->assertDontSee(__('notifications.order.placed.title', ['number' => Num::toFa((string) $order->number)]))
            ->assertSee(__('notifications.order.confirmed.title', ['number' => Num::toFa((string) $order->number)]));

        $this->actingAs($customer, 'customer')->post(route('account.notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $customer->unreadNotifications()->count());

        $this->actingAs($customer, 'customer')->delete(route('account.notifications.destroy', ['id' => $first->id]))->assertRedirect();
        $this->assertSame(1, $customer->notifications()->count());

        $this->actingAs($customer, 'customer')->delete(route('account.notifications.clear'))->assertRedirect(route('account.notifications'));
        $this->assertSame(0, $customer->notifications()->count());
    }

    public function test_a_customer_cannot_touch_someone_elses_notification(): void
    {
        [, $seller, $customer] = $this->memberOrderWithSeller();
        $theirs = $seller->customer->notifications()->sole();

        $this->actingAs($customer, 'customer')->get(route('account.notifications.open', ['id' => $theirs->id]))->assertNotFound();
        $this->actingAs($customer, 'customer')->post(route('account.notifications.read', ['id' => $theirs->id]))->assertNotFound();
        $this->actingAs($customer, 'customer')->delete(route('account.notifications.destroy', ['id' => $theirs->id]))->assertNotFound();
        $this->actingAs($customer, 'customer')->delete(route('account.notifications.clear'));

        $this->assertNotNull($theirs->fresh());
        $this->assertNull($theirs->fresh()->read_at);
        $this->actingAs($customer, 'customer')->get(route('account.notifications'))->assertDontSee($theirs->data['title']);

        // بی ورود ← صفحه‌ی ورود
        $this->app['auth']->forgetGuards();
        $this->get(route('account.notifications'))->assertRedirect();
    }

    public function test_links_go_only_inside_the_site(): void
    {
        $this->assertSame('/order/abc', InAppMessage::safeUrl('/order/abc'));
        $this->assertNull(InAppMessage::safeUrl('https://evil.example'));
        $this->assertNull(InAppMessage::safeUrl('//evil.example'));
        $this->assertNull(InAppMessage::safeUrl('/\\evil.example'));

        $customer = $this->member();
        $customer->notify(new InAppMessage('announcement', 'عنوان', 'متن', 'https://evil.example'));
        $note = $customer->notifications()->sole();
        $this->assertNull($note->data['url']);
        $this->actingAs($customer, 'customer')->get(route('account.notifications.open', ['id' => $note->id]))
            ->assertRedirect(route('account.notifications'));
    }

    public function test_manager_messages_approved_sellers_or_one_seller(): void
    {
        $approved = $this->approvedSeller();
        $pending = Seller::factory()->status(SellerStatus::Pending)->create();
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        Livewire::test(ListSellers::class)
            ->callAction(TestAction::make('announce'), ['title' => 'جمعه بسته است', 'body' => 'روز جمعه جنس گرفته نمی‌شود.', 'url' => '/sell/commissions'])
            ->assertHasNoActionErrors();

        $note = $approved->customer->notifications()->sole();
        $this->assertSame('announcement', $note->data['kind']);
        $this->assertSame('/sell/commissions', $note->data['url']);
        $this->assertSame(0, $pending->customer->notifications()->count());

        // لینک بیرونی رد می‌شود
        Livewire::test(ListSellers::class)
            ->callAction(TestAction::make('announce'), ['title' => 'x', 'body' => 'y', 'url' => 'https://evil.example'])
            ->assertHasActionErrors(['url']);

        Livewire::test(ViewSeller::class, ['record' => $pending->getKey()])
            ->callAction(TestAction::make('message'), ['title' => 'مدرک کم است', 'body' => 'عکس تذکره را دوباره بفرستید.'])
            ->assertHasNoActionErrors();
        $this->assertSame('مدرک کم است', $pending->customer->notifications()->sole()->data['title']);

        // کارمند سفارش دکمه را نمی‌بیند
        $this->actingAs($this->staff());
        $this->assertFalse((bool) auth()->user()->role->canManageSettings());
    }

    public function test_header_shows_the_last_saved_address_on_the_left(): void
    {
        $customer = $this->member();
        $address = new CustomerAddress([
            'recipient_name' => 'احمد', 'recipient_phone' => '0700111222', 'province_id' => Province::query()->where('code', 'KAB')->value('id'),
            'district' => 'کارته‌ی چهار', 'address_line' => 'سرک اول، خانه‌ی سبز', 'last_used_at' => now(),
        ]);
        $address->customer_id = $customer->id;
        $address->save();

        $this->actingAs($customer, 'customer')->get('/')
            ->assertOk()
            ->assertSee(__('store.header.deliver_to_address', ['address' => $address->fresh()->summary()]))
            ->assertSee(route('account.addresses'), false);
    }
}
