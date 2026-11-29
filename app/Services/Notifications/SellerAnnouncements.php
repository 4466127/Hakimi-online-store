<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Enums\SellerStatus;
use App\Models\Seller;
use App\Models\User;
use App\Notifications\InAppMessage;
use App\Services\ActivityLogger;
use Illuminate\Support\Str;

/**
 * پیام بازارک به فروشندگان (اعلان بازارگاه یا پیام مدیر؛ ۸ قوس ۱۴۰۵). فقط درون سایت.
 *
 * - همه‌ی فروشندگان تأییدشده، یا یک فروشنده.
 * - هر ارسال یک شناسه دارد؛ اگر دکمه دو بار زده شود، هر فروشنده یک پیام می‌گیرد.
 * - در «تاریخچه‌ی فعالیت» ثبت می‌شود (چه کسی، به چند نفر).
 */
class SellerAnnouncements
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /** @return int تعداد گیرنده‌ها */
    public function toApprovedSellers(string $title, string $body, ?string $url, User $actor, ?string $batch = null): int
    {
        $batch ??= (string) Str::uuid();
        $count = 0;

        Seller::query()->where('status', SellerStatus::Approved->value)->with('customer')
            ->chunkById(200, function ($sellers) use ($title, $body, $url, $batch, &$count): void {
                foreach ($sellers as $seller) {
                    $count += $this->send($seller, $title, $body, $url, $batch) ? 1 : 0;
                }
            });

        $this->logger->log('seller.announcement_sent', null, ['title' => $title, 'recipients' => $count, 'batch' => $batch], $actor);

        return $count;
    }

    public function toSeller(Seller $seller, string $title, string $body, ?string $url, User $actor, ?string $batch = null): bool
    {
        $batch ??= (string) Str::uuid();
        $sent = $this->send($seller->loadMissing('customer'), $title, $body, $url, $batch);
        $this->logger->log('seller.message_sent', $seller, ['title' => $title, 'batch' => $batch], $actor);

        return $sent;
    }

    private function send(Seller $seller, string $title, string $body, ?string $url, string $batch): bool
    {
        $customer = $seller->customer;
        if ($customer === null) {
            return false;
        }

        $customer->notify(new InAppMessage(
            kind: 'announcement',
            title: trim($title),
            body: trim($body),
            url: InAppMessage::safeUrl($url !== null ? trim($url) : null),
            key: 'announcement.'.$batch,
        ));

        return true;
    }
}
