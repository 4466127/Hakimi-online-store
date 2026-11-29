<?php

declare(strict_types=1);

namespace App\Filament\Resources\Sellers\Pages;

use App\Filament\Resources\Sellers\SellerMessageForm;
use App\Filament\Resources\Sellers\SellerResource;
use App\Models\User;
use App\Services\Notifications\SellerAnnouncements;
use App\Support\Num;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListSellers extends ListRecords
{
    protected static string $resource = SellerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // اعلان بازارگاه به همه‌ی فروشندگان تأییدشده (پیام درون سایت؛ ۸ قوس ۱۴۰۵)
            Action::make('announce')
                ->label(__('admin.sellers.announce'))
                ->icon(Heroicon::OutlinedMegaphone)
                ->color('gray')
                ->visible(fn (): bool => (bool) auth()->user()?->role->canManageSettings())
                ->modalHeading(__('admin.sellers.announce'))
                ->modalDescription(__('admin.sellers.announce_help'))
                ->modalSubmitActionLabel(__('admin.sellers.send'))
                ->schema(SellerMessageForm::schema())
                ->action(function (array $data): void {
                    /** @var User $user */
                    $user = auth()->user();
                    abort_unless($user->role->canManageSettings(), 403);

                    $count = app(SellerAnnouncements::class)->toApprovedSellers(
                        (string) $data['title'], (string) $data['body'], $data['url'] ?? null, $user,
                    );
                    Notification::make()->success()
                        ->title(__('admin.sellers.announced', ['count' => Num::toFa((string) $count)]))
                        ->send();
                }),
        ];
    }
}
