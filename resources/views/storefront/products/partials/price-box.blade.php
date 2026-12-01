{{--
    قیمت نوع انتخاب‌شده، قیمت قبلی، کد جنس و موجودی (با Alpine؛ متن‌ها از سرور فرمت شده می‌آید).
    اگر قیمت نوع‌ها فرق دارد، بازه‌ی «کمترین – بیشترین» نوع‌های قابل خرید هم زیرش (۱۰ قوس ۱۴۰۵).
    باید داخل x-data="productPicker(...)" باشد. ورودی: $current، $range
--}}
<div class="mt-6 rounded-2xl bg-gray-50 p-4">
    @if ($current)
        <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
            <p class="text-2xl font-bold text-gray-900" x-text="current ? current.price : ''">{{ $current['price'] }}</p>
            <p class="text-sm text-gray-400 line-through" x-show="current && current.compare" @if (! $current['compare']) x-cloak @endif x-text="current ? current.compare : ''">{{ $current['compare'] }}</p>
        </div>
        @if ($range ?? null)
            <p class="mt-1 text-xs text-gray-500">{{ __('store.product.price_range', ['range' => $range]) }}</p>
        @endif
        <p class="mt-2 text-sm text-gray-600" x-show="current && current.sku">
            {{ __('store.product.sku') }}: <span dir="ltr" x-text="current ? current.sku : ''">{{ $current['sku'] }}</span>
        </p>

        <p x-show="current && current.available && ! current.low" @if (! $current['available'] || $current['low']) x-cloak @endif class="mt-2 flex items-center gap-1.5 text-sm font-medium text-brand-700">
            @svg('heroicon-o-check-circle', 'size-5') {{ __('store.product.in_stock') }}
        </p>
        <p x-show="current && current.available && current.low" @if (! $current['low']) x-cloak @endif class="mt-2 flex items-center gap-1.5 text-sm font-medium text-accent-800">
            @svg('heroicon-o-exclamation-triangle', 'size-5')
            <span x-text="current ? current.leftText : ''">{{ $current['leftText'] }}</span>
        </p>
        <p x-show="! current || ! current.available" @if ($current['available']) x-cloak @endif class="mt-2 flex items-center gap-1.5 text-sm font-medium text-red-700">
            @svg('heroicon-o-x-circle', 'size-5') {{ __('store.product.out_of_stock') }}
        </p>
    @else
        <p class="text-sm font-medium text-red-700">{{ __('store.product.no_variant') }}</p>
    @endif
</div>
