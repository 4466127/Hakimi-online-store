{{--
    کارت جنس در لیست‌ها (دسته، جستجو، صفحه‌ی اصلی، جنس مرتبط، علاقه‌مندی‌ها). الگو: کارت‌های علی‌بابا،
    با رنگ و نوشته‌ی بازارک (۱۰ قوس ۱۴۰۵).

    - عکس در خانه‌ی مربع روشن (بی پرش صفحه: اندازه‌ی ثابت). با موس: بزرگ‌نمایی آرام و اگر جنس عکس دوم دارد،
      عکس دوم؛ عکس دوم فقط وقتی موس می‌آید دانلود می‌شود (انترنت کم). «حرکت کمتر» دستگاه رعایت می‌شود.
    - موبایل: با لمس کمی فرو می‌رود؛ دکمه‌ی «نگاه سریع» و قلب همیشه دیده می‌شود.
    - همه‌ی نشان‌ها و عددها واقعی است (App\Services\Catalog\ProductCardPresenter): قیمت یا بازه‌ی قیمت از نوع‌های
      قابل خرید، تخفیف از قیمت قبلی، «پرفروش» و «… فروش» از سفارش‌های واقعی، «تازه» از تاریخ انتشار،
      «تأییدشده» فقط برای فروشنده‌ای که مدیر تأییدش کرده. امتیاز و نظر نیست (هنوز ساخته نشده).
    - بی جاوااسکریپت: کل کارت لینک صفحه‌ی جنس است؛ قلب پنهان می‌ماند و «نگاه سریع» صفحه‌ی جنس را باز می‌کند.

    $product بهتر است با ProductCatalog::forCards بارگذاری شده باشد (بی N+1).
--}}
@props(['product'])
@inject('presenter', 'App\Services\Catalog\ProductCardPresenter')
@inject('store', 'App\Services\StoreInfo')
@php
    $card = $presenter->present($product);
    $image = $card['image'];
    $hover = $card['hoverImage'];
    $name = $card['name'];
    $sizes = '(min-width: 1280px) 13rem, (min-width: 1024px) 18vw, (min-width: 640px) 30vw, 46vw';
    $deliveryText = $store->deliveryProvincesText();
    $num = fn (int $n): string => \App\Support\Num::toFa((string) $n);
@endphp

<article x-data="productCard({{ $card['id'] }})" @mouseenter.once="loadHover()"
         class="group relative flex h-full flex-col rounded-2xl bg-white ring-1 ring-gray-200/80 transition duration-300 ease-out hover:-translate-y-0.5 hover:shadow-[0_10px_28px_-12px_rgba(15,30,46,0.28)] hover:ring-gray-300 active:scale-[0.985] has-[a:focus-visible]:ring-2 has-[a:focus-visible]:ring-brand-600 motion-reduce:transition-none motion-reduce:hover:translate-y-0 motion-reduce:active:scale-100">
    {{-- عکس --}}
    <div class="relative m-1.5 mb-0 overflow-hidden rounded-xl bg-gray-100 sm:m-2 sm:mb-0">
        <div class="relative aspect-square">
            @if ($image)
                <picture>
                    @if ($image->avifSrcset() !== '')
                        <source type="image/avif" srcset="{{ $image->avifSrcset() }}" sizes="{{ $sizes }}">
                    @endif
                    <img src="{{ $image->url(300) }}" srcset="{{ $image->srcset() }}" sizes="{{ $sizes }}"
                         width="300" height="300" loading="lazy" decoding="async" alt="{{ $image->altText($name) }}"
                         @if ($hover) :class="hoverReady && 'group-hover:opacity-0'" @endif
                         class="absolute inset-0 size-full object-contain p-2 mix-blend-multiply transition duration-500 ease-out group-hover:scale-[1.06] motion-reduce:transition-none motion-reduce:group-hover:scale-100 {{ $card['inStock'] ? '' : 'opacity-50 grayscale' }}">
                </picture>
                @if ($hover)
                    {{-- عکس دوم: src تا آمدن موس خالی است (هیچ دانلودی در موبایل و پیش از دیدن) --}}
                    <img x-ref="hover" data-src="{{ $hover->url(300) }}" data-srcset="{{ $hover->srcset() }}" sizes="{{ $sizes }}"
                         width="300" height="300" decoding="async" alt="" aria-hidden="true"
                         :class="hoverReady && 'group-hover:opacity-100'"
                         class="pointer-events-none absolute inset-0 size-full object-contain p-2 opacity-0 mix-blend-multiply transition duration-500 ease-out group-hover:scale-[1.06] motion-reduce:transition-none motion-reduce:group-hover:scale-100">
                @endif
            @else
                <div class="absolute inset-0 flex items-center justify-center text-gray-300" aria-hidden="true">
                    @svg('heroicon-o-photo', 'size-12')
                </div>
            @endif
        </div>

        {{-- تخفیف --}}
        @if ($card['discount'] > 0)
            <span class="absolute start-2 top-2 rounded-full bg-red-600 px-2 py-0.5 text-xs font-bold text-white shadow-sm">
                {{ $card['upTo']
                    ? __('store.card.up_to', ['percent' => $num($card['discount'])])
                    : __('store.product.discount_badge', ['percent' => $num($card['discount'])]) }}
            </span>
        @endif

        {{-- علاقه‌مندی (فقط با جاوااسکریپت؛ در همین دستگاه ذخیره می‌شود) --}}
        <button type="button" x-cloak @click="$store.wishlist.toggle(id)"
                :aria-pressed="$store.wishlist.has(id) ? 'true' : 'false'"
                :aria-label="$store.wishlist.has(id) ? @js(__('store.card.wishlist_remove', ['name' => $name])) : @js(__('store.card.wishlist_add', ['name' => $name]))"
                :class="$store.wishlist.has(id) ? 'text-red-600 opacity-100' : 'text-gray-600 pointer-fine:opacity-0 pointer-fine:group-hover:opacity-100 pointer-fine:focus-visible:opacity-100'"
                class="absolute end-1.5 top-1.5 z-10 flex size-9 items-center justify-center rounded-full bg-white/90 shadow-sm ring-1 ring-black/5 transition hover:scale-110 hover:text-red-600 motion-reduce:transition-none">
            <svg x-show="! $store.wishlist.has(id)" class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
            <svg x-show="$store.wishlist.has(id)" class="size-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="m11.645 20.91-.007-.003-.022-.012a15.247 15.247 0 0 1-.383-.218 25.18 25.18 0 0 1-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0 1 12 5.052 5.5 5.5 0 0 1 16.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 0 1-4.244 3.17 15.247 15.247 0 0 1-.383.219l-.022.012-.007.004-.003.001a.752.752 0 0 1-.704 0l-.003-.001Z"/></svg>
        </button>

        {{-- نگاه سریع: لینک صفحه‌ی جنس که با جاوااسکریپت پنجره باز می‌کند --}}
        <a href="{{ $card['url'] }}" @click.prevent="$dispatch('bz-quick-view', @js(['url' => $card['quickUrl'], 'page' => $card['url']]))"
           aria-label="{{ __('store.card.quick_view_of', ['name' => $name]) }}" title="{{ __('store.card.quick_view') }}"
           class="absolute start-1.5 bottom-1.5 z-10 flex h-9 items-center gap-1.5 rounded-full bg-white/90 px-2.5 text-xs font-medium text-gray-700 shadow-sm ring-1 ring-black/5 transition hover:bg-white hover:text-brand-700 focus-visible:opacity-100 motion-reduce:transition-none">
            @svg('heroicon-o-eye', 'size-5')
            <span class="hidden pointer-fine:group-hover:inline">{{ __('store.card.quick_view') }}</span>
        </a>

        @if ($card['imageCount'] > 1)
            <span class="pointer-events-none absolute end-2 bottom-2 rounded-full bg-black/45 px-1.5 text-[0.65rem] leading-5 text-white pointer-fine:opacity-0 pointer-fine:group-hover:opacity-100" aria-hidden="true">
                {{ __('store.card.images', ['n' => $num($card['imageCount'])]) }}
            </span>
        @endif

        @unless ($card['inStock'])
            <span class="absolute inset-x-2 top-1/2 -translate-y-1/2 rounded-lg bg-gray-900/75 px-2 py-1 text-center text-xs font-medium text-white">{{ __('store.product.out_of_stock') }}</span>
        @endunless
    </div>

    <div class="flex flex-1 flex-col gap-1 px-2.5 pt-2 pb-2.5 sm:px-3 sm:pb-3">
        {{-- نشان‌ها: پرفروش و تازه (فقط داده‌ی واقعی) --}}
        @if ($card['isBestseller'] || $card['isNew'])
            <p class="flex flex-wrap gap-1">
                @if ($card['isBestseller'])
                    <span data-badge="bestseller" class="inline-flex items-center gap-0.5 rounded bg-accent-100 px-1.5 text-[0.7rem] leading-5 font-bold text-accent-800">
                        @svg('heroicon-s-fire', 'size-3.5') {{ __('store.card.bestseller') }}
                    </span>
                @endif
                @if ($card['isNew'])
                    <span data-badge="new" class="rounded bg-brand-50 px-1.5 text-[0.7rem] leading-5 font-bold text-brand-800">{{ __('store.card.new') }}</span>
                @endif
            </p>
        @endif

        {{-- نام: لینکِ کشیده روی کل کارت --}}
        <a href="{{ $card['url'] }}" class="after:absolute after:inset-0 after:rounded-2xl focus:outline-none">
            <h3 class="line-clamp-2 min-h-12 text-sm leading-6 font-medium text-gray-800 group-hover:text-brand-800">{{ $name }}</h3>
        </a>

        @if ($card['priceText'])
            <div class="mt-auto pt-1">
                <p class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                    <span class="text-[0.95rem] font-bold tracking-tight sm:text-base {{ $card['inStock'] ? 'text-gray-900' : 'text-gray-400' }}">{{ $card['priceText'] }}</span>
                    @if ($card['compareText'])
                        <span class="text-xs text-gray-400 line-through">{{ $card['compareText'] }}</span>
                    @endif
                </p>

                @if ($card['soldText'] || $card['fewLeft'])
                    <p class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-gray-500">
                        @if ($card['soldText'])<span>{{ $card['soldText'] }}</span>@endif
                        @if ($card['fewLeft'])<span class="font-medium text-accent-800">{{ $card['fewLeft'] }}</span>@endif
                    </p>
                @endif
            </div>
        @endif

        {{-- تحویل و فروشنده --}}
        <div class="mt-1 space-y-0.5 text-[0.7rem] leading-5 text-gray-500">
            @if ($deliveryText !== '' && $card['inStock'])
                <p class="flex items-center gap-1 text-brand-700">
                    @svg('heroicon-o-truck', 'size-3.5 shrink-0')
                    <span class="truncate">{{ __('store.card.delivery', ['provinces' => $deliveryText]) }}</span>
                </p>
            @endif
            <p class="flex items-center gap-1" title="{{ $card['seller']['own'] ? __('store.card.own_help') : ($card['seller']['verified'] ? __('store.card.verified_help') : '') }}">
                @if ($card['seller']['own'])
                    @svg('heroicon-s-building-storefront', 'size-3.5 shrink-0 text-navy-700')
                    <span class="truncate font-medium text-navy-800">{{ $card['seller']['name'] }}</span>
                @else
                    <span class="truncate">{{ $card['seller']['name'] }}</span>
                    @if ($card['seller']['verified'])
                        <span data-badge="verified" class="inline-flex shrink-0 items-center gap-0.5 font-bold text-sky-700">
                            @svg('heroicon-s-check-badge', 'size-3.5') {{ __('store.card.verified') }}
                        </span>
                    @endif
                @endif
            </p>
        </div>
    </div>
</article>
