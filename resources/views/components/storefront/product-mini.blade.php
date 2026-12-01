{{--
    کارت کوچک جنس در پنل‌های رنگی صفحه‌ی اصلی (الگو: پنل‌های «EU local stock / EU Picks» علی‌بابا):
    فقط عکس، قیمت (یا بازه) و قیمت قبلی. همان داده‌ی واقعی کارت بزرگ (ProductCardPresenter).
--}}
@props(['product'])
@inject('presenter', 'App\Services\Catalog\ProductCardPresenter')
@php
    $card = $presenter->present($product);
    $image = $card['image'];
    $num = fn (int $n): string => \App\Support\Num::toFa((string) $n);
@endphp

<a href="{{ $card['url'] }}" class="group flex h-full flex-col overflow-hidden rounded-xl bg-white p-1.5 transition hover:shadow-md motion-reduce:transition-none">
    <span class="relative block aspect-square overflow-hidden rounded-lg bg-gray-100">
        @if ($image)
            <img src="{{ $image->url(300) }}" srcset="{{ $image->srcset() }}" sizes="(min-width: 1024px) 8rem, 40vw"
                 width="300" height="300" loading="lazy" decoding="async" alt="{{ $image->altText($card['name']) }}"
                 class="absolute inset-0 size-full object-contain p-1.5 mix-blend-multiply transition duration-500 ease-out group-hover:scale-[1.06] motion-reduce:transition-none motion-reduce:group-hover:scale-100">
        @else
            <span class="absolute inset-0 flex items-center justify-center text-gray-300" aria-hidden="true">@svg('heroicon-o-photo', 'size-8')</span>
        @endif
        @if ($card['discount'] > 0)
            <span class="absolute start-1 top-1 rounded bg-red-600 px-1.5 text-[0.65rem] leading-5 font-bold text-white">
                {{ $card['upTo'] ? __('store.card.up_to', ['percent' => $num($card['discount'])]) : __('store.product.discount_badge', ['percent' => $num($card['discount'])]) }}
            </span>
        @endif
    </span>
    <h3 class="mt-1.5 line-clamp-1 px-0.5 text-xs font-normal text-gray-600">{{ $card['name'] }}</h3>
    @if ($card['priceText'])
        <span class="mt-auto px-0.5 pt-0.5 text-sm font-bold text-gray-900">{{ $card['priceText'] }}</span>
        @if ($card['compareText'])
            <span class="px-0.5 text-[0.7rem] text-gray-400 line-through">{{ $card['compareText'] }}</span>
        @endif
    @endif
</a>
