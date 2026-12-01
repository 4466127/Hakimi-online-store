# نقطه‌های ورودی (HTTP و سرویس) — سفارش، پرداخت، بازپرداخت

> ۱ قوس ۱۴۰۵. **همه‌ی این‌ها طرح است و هنوز ساخته نشده** (منتظر تأیید `docs/ASSESSMENT_AND_PLAN.md`). نام و فیلد‌های سمت **حساب‌پی** عمداً نوشته نشده؛ بعد از دیدن مستندات رسمی در «درایور» ثبت می‌شود (`docs/PAYMENTS_AND_CHECKOUT.md` بخش ۸).
> سایت فعلاً صفحه‌های Blade است و JSON API جدا ندارد (سبد هم فورم ساده است). برای پنل مدیریت (Filament) «API» نیست: هر عمل یک متد سرویس است که فقط از پنل صدا زده می‌شود و با Policy محافظت می‌شود.

## ۱. صفحه‌های مشتری (web، با CSRF)

> **وضعیت واقعی (۲ قوس ۱۴۰۵، مرحله‌ی ۲-۲ ساخته شد):** `GET/POST /checkout`، `GET /order/{uuid}`، `GET/POST /track` و `GET /account/orders` **ساخته شده‌اند**. نام محدودیت‌ها در کد: `throttle:checkout` (۱۰ در دقیقه از یک IP) و `throttle:order-track` (۱۵ در دقیقه). `collection_point_id` اختیاری است (خالی = اولین نمایندگی فعال). «کلید Idempotency فورم»، لغو توسط مشتری، و پرداخت آنلاین (`/order/{uuid}/pay`، `/payments/{uuid}/return`، webhook) **هنوز ساخته نشده‌اند** (مرحله‌ی ۵، منتظر حساب پذیرنده‌ی حساب‌پی).

> **مرحله‌ی ۳ (۲ قوس ۱۴۰۵) ساخته شد:** `GET /admin/receipts/{payment-uuid}` (رسید چاپی؛ فقط کاربر پنل با اجازه‌ی `PaymentPolicy@view`). ثبت پول نقد **آدرس عمومی ندارد** و فقط از صفحه‌ی سفارش در پنل و با **کد تحویل** انجام می‌شود (`CashCollectionService::collect`). نام‌های واقعی سرویس‌ها: `PaymentStateMachine::markPaid/fail/syncOrder`، `CashCollectionService::collect/handOver/heldByCourier`، `OrderWorkflow::assignCourier/advanceTo`.

| متد و مسیر | کار | محافظت |
|---|---|---|
| `GET /checkout` | تسویه‌ی یک‌صفحه‌ای (سبد را می‌خواند) | سبد خالی ← برگشت به سبد |
| `POST /checkout` | ساختن سفارش + `payments` اولیه | `throttle:storefront-checkout` (۱۰/ساعت/IP)، Form Request، کلید `Idempotency-Key` (توکن فورم) تا دو بار زدن دو سفارش نسازد |
| `GET /order/{uuid}` | صفحه‌ی سفارش (وضعیت، پرداخت، تاریخچه) | uuid حدس‌ناپذیر؛ اگر وارد شده: مالک؛ مهمان: فقط با نشانی کامل |
| `POST /order/{uuid}/cancel` | لغو توسط مشتری (فقط `pending`) | مالک؛ دلیل اختیاری |
| `POST /order/{uuid}/pay` | شروع/تکرار پرداخت آنلاین | فقط سفارشی که `unpaid`/`failed` و روش آنلاین دارد؛ `throttle` |
| `GET /payments/{paymentUuid}/return` | صفحه‌ی بازگشت از درگاه | **فقط اطلاع‌رسانی**؛ هیچ وضعیتی را عوض نمی‌کند (حداکثر یک پرسش از درگاه برای تازه‌سازی) |
| `GET/POST /track` | پیگیری با شماره‌ی سفارش + تلفن/ایمیل | `throttle:storefront-track` (۵/دقیقه/IP)، پیام یکسان برای «پیدا نشد» |
| `GET /account/orders` | سفارش‌های من | `auth:customer` |

> **مرحله‌ی ۵، حساب‌پی (۳ قوس ۱۴۰۵) ساخته شد**، از روی مستندات رسمی (`docs/hesabpay.md`):
> - `POST /order/{uuid}/pay`: رفتن دوباره به صفحه‌ی حساب‌پی (`throttle:online-payment`، ۱۰ در دقیقه).
> - `POST /order/{uuid}/pay/cash`: عوض کردن به نقد.
> - `GET /payment/hesabpay/{payment-uuid}/return` و `/failed`: فقط پیام؛ هیچ وضعیتی عوض نمی‌شود.
> - `POST /webhooks/hesabpay`: بی CSRF، `throttle:payment-webhook` ۱۲۰ در دقیقه.
>   - امضای نادرست ← ۴۰۱؛ JSON نادرست ← ۴۰۰؛ حساب‌پی در دسترس نیست ← ۵۰۳ (حساب‌پی دوباره می‌فرستد).
>   - آزمون پورتال ← `{"success":true}`؛ پیام پرداخت ← ۲۰۰ با `outcome`.
> - سرویس‌ها: `OnlinePaymentService::begin/handle/switchToCash/cancelStale` و `HesabPayGateway::start/verify/lookup`.

### ۱ب. تکه‌های جاوااسکریپت کشف اجناس (۱۰ قوس ۱۴۰۵، الگو: علی‌بابا) — ساخته شد
همه فقط خواندنی، GET، `throttle:storefront-browse` (۱۲۰ در دقیقه از یک IP)، `noindex` (`SeoController::PRIVATE_PATHS`) و با همان قاعده‌ی دیده شدن لیست‌ها (`ProductCatalog::base`). هیچ تغییری در سبد، سفارش، پرداخت یا موجودی.

| متد و مسیر | کار | خروجی |
|---|---|---|
| `GET /quick/{slug}` | «نگاه سریع» | تکه‌ی HTML (بی قالب) با گالری، نوع‌ها، قیمت هر نوع، موجودی و فورم `POST /cart/add`؛ جنس پنهان ← ۴۰۴ |
| `GET /products/cards?ids=12,5,9&exclude=5` | کارت علاقه‌مندی‌ها/بازدیدهای اخیر | چند `<li>` به ترتیب شناسه‌ها (حداکثر ۲۴)؛ شناسه‌ی ناجور یا جنس پنهان کنار گذاشته می‌شود؛ خالی = هیچ |
| `GET /search/suggest?q=` | پیشنهاد جستجو | JSON `{products: [{name, url, image, price}], categories: [{name, url}], all}`؛ کمتر از ۲ حرف ← آرایه‌های خالی |
| `GET /wishlist` | صفحه‌ی علاقه‌مندی‌ها | پوسته‌ی صفحه؛ فهرست در `localStorage` همان دستگاه |

## ۲. Webhook درگاه

`POST /webhooks/{provider}` (مثلاً `hesabpay`) — **بیرون از CSRF**، فقط HTTPS.
1. محدودیت درخواست جدا؛ بدنه‌ی خام ذخیره می‌شود (در `payment_events`، بدون هدر کلید).
2. **اصالت** طبق مستندات رسمی درگاه بررسی می‌شود (روش امضا/کلید: `[در انتظار مستندات]`). نامعتبر ← `401` + ثبت `signature_valid=false` + هشدار.
3. `(provider, event_id)` یکتا: رویداد تکراری ← `200` بدون اثر (idempotent).
4. پرداخت پیدا می‌شود (`provider_reference` یا `idempotency_key`)؛ مبلغ، ارز و مرجع با سفارش مطابقت داده می‌شود؛ ناهماهنگ ← `failed` + هشدار، نه `paid`.
5. گذار وضعیت با قفل و ماشین وضعیت؛ پاسخ سریع `200` (کارهای سنگین در صف).
6. شکست داخلی ← `5xx` تا درگاه دوباره بفرستد (اگر درگاه تلاش مجدد دارد؛ `[در انتظار مستندات]`).

## ۳. واسط درگاه (PHP)

```php
interface PaymentGateway {
    public function code(): string;                                  // 'hesabpay'
    public function capabilities(): GatewayCapabilities;             // ارزها، کشورها، بازپرداخت کامل/جزئی، webhook
    public function createSession(Payment $p, CheckoutReturnUrls $u): GatewaySession; // آدرس صفحه‌ی میزبانی‌شده + مرجع
    public function verifyWebhook(Request $r): VerifiedEvent;        // بی‌اعتبار ← استثنا
    public function fetchStatus(string $reference): GatewayStatus;   // پرسش سرور-به-سرور (تأیید یا انقضا)
    public function refund(Payment $p, string $amount, string $key): GatewayRefund; // فقط اگر capabilities اجازه دهد
}
```
درایورها: `HesabPayGateway` (مرحله‌ی ۵)، و پول نقد که واسط درگاه ندارد و با `CashCollectionService` کار می‌کند. حواله (`Manual`) به تصمیم صاحب پروژه ساخته نمی‌شود.

> **واسط واقعیِ ساخته‌شده (مرحله‌ی ۳):** `App\Services\Payments\Gateways\PaymentGateway` با `code()`، `isReady()`، `start(Payment, Order): GatewayStart` و `verify(payload, headers): GatewayEvent`؛ تنها پیاده‌سازی امروز `LogGateway` است که **هیچ پولی جابه‌جا نمی‌کند** و `isReady() === false`. `PaymentGatewayManager::isReady(PaymentMethod)` نگه می‌دارد که روش درگاهیِ آماده‌نشده به مشتری نشان داده نشود.

## ۴. عمل‌های پنل مدیریت (سرویس‌ها)

| سرویس | عمل | دسترسی | دلیل؟ |
|---|---|---|---|
| `OrderService::confirm/process/ship/deliver/cancel` | گذار وضعیت سفارش فروشنده | مدیر، کارمند سفارش (پیک: فقط `deliver`) | لغو و override بلی |
| `CashCollectionService::collect(Order, CashCollection, User)` ✓ (مرحله‌ی ۳؛ نام طرح قدیمی: `PaymentService::recordCashCollection`) | ثبت پول نقد **با بررسی کد تحویل** + رسید | مدیر، کارمند سفارش، پیک (فقط سفارش واگذارشده‌ی خودش و فقط دمِ در) | اختلاف مبلغ بلی |
| `CashCollectionService::handOver(payments, User)` ✓ | تحویل گرفتن پولِ دست پیک (صندوق) | صاحب، مدیر، کارمند سفارش | لاگ |
| `PaymentService::confirmTransfer / rejectTransfer` | حواله | مدیر | بلی |
| `RefundService::request / approve / markCompleted / reject` | بازپرداخت | درخواست: کارمند/مدیر؛ تأیید: مدیر/صاحب | بلی |
| `ReturnService::request / receive / close` | برگشت جنس | مدیر، کارمند | بلی |
| `OrderAccounting::postOrder(Order)` ✓ (مرحله‌ی ۴؛ به‌جای `PaymentAllocator`) | سند هر خط تحویل‌شده و پول‌رسیده از روی کپی قاعده + طلب فروشنده (بی‌تکرار) | خودکار (بعد از «پول رسید» و «تحویل شد») | لاگ |
| `OrderAccounting::reverseSellerOrder` ✓ | برگشت طلب و کمیسیون بعد از برگشت جنس، همان نرخ | خودکار (گذار `returned`) | لاگ |
| `SellerLedger::settle(Seller, ?amount, method, User, reference…)` ✓ | تسویه‌ی کامل/جزئی از «قابل تسویه» | صاحب/مدیر | بلی (مرجع برای انتقال) |
| `PaymentAllocator::allocate(Payment)` (ساخته نشد) | تقسیم پولِ رسیده بین سفارش‌های فروشنده‌ها (کوچک‌ترین واحد پول، روش «بیشترین باقی‌مانده»، مجموع دقیقاً برابر پول رسیده؛ بی‌تکرار با کلید یکتای `payment_id + seller_order_id + component`) | خودکار (بعد از تأیید پول؛ نه از پنل) | لاگ |
| `CommissionRuleService::create/update` | قاعده‌ی کمیسیون | صاحب/مدیر | بلی (لاگ) |
| `SettlementService::record / adjust` (نام طرح؛ واقعی: `SellerLedger::settle`، `CommissionService::adjust`) | تسویه و اصلاح مانده | صاحب/مدیر | بلی |
| `GET /admin/settlement-receipts/{uuid}` ✓ | رسید چاپی تسویه | صاحب/مدیر (`SellerSettlementPolicy@view`) | — |

هر کدام: transaction، `lockForUpdate`، ماشین وضعیت، `order_status_history`، `activity_log` (با دلیل)، و بی‌تکراری با `idempotency_key`.

## ۵. خطاها
همه‌ی خطاهای کسب‌وکار `DomainException` با کد پایدار (`stock.insufficient`، `payment.not_collectable`، `payment.already_paid`، `order.transition_denied`…) و پیام دری از `lang/fa`. فورم‌ها خطا را بالای صفحه نشان می‌دهند.
