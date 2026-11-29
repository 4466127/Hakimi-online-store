<?php

declare(strict_types=1);

namespace App\Filament\Resources\Sellers;

use Filament\Forms\Components\Field;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

/**
 * فورم «پیام به فروشندگان» / «پیام به این فروشنده» (۸ قوس ۱۴۰۵). پیام فقط درون سایت
 * (زنگوله‌ی فروشنده) می‌رسد؛ پیامک و ایمیل نیست.
 */
class SellerMessageForm
{
    /** @return list<Component|Field> */
    public static function schema(): array
    {
        return [
            TextInput::make('title')
                ->label(__('admin.sellers.message_title'))
                ->placeholder(__('admin.sellers.message_title_placeholder'))
                ->required()
                ->maxLength(120),
            Textarea::make('body')
                ->label(__('admin.sellers.message_body'))
                ->placeholder(__('admin.sellers.message_body_placeholder'))
                ->required()
                ->maxLength(1000)
                ->rows(4),
            TextInput::make('url')
                ->label(__('admin.sellers.message_url'))
                ->placeholder('/sell/commissions')
                ->helperText(__('admin.sellers.message_url_help'))
                ->maxLength(200)
                ->regex('/^\/(?!\/)[^\s\\\\]*$/')
                ->validationMessages(['regex' => __('admin.sellers.message_url_invalid')])
                ->extraInputAttributes(['dir' => 'ltr']),
        ];
    }
}
