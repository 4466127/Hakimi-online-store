{{--
    سربرگ فروشگاه (الگو: دیجی‌کالا):
      ردیف ۱: لوگو، جستجو، حساب و سبد (در موبایل: لوگو، جستجو و تماس در یک خط)
      ردیف ۲ (کمپیوتر و تبلت): منوی «دسته‌بندی اجناس»، «در بازارک بفروشید!»، و سمت چپ «تحویل به …»
        (آخرین آدرس ذخیره‌شده‌ی مشتری، مثل دیجی‌کالا؛ وگرنه ولایت‌های تحویل)
      زنگوله‌ی پیام‌ها (۸ قوس ۱۴۰۵) برای مشتری واردشده، با شمار خوانده‌نشده‌ها (کمپیوتر و موبایل)
      جستجوی بزرگ با دکمه و پیشنهاد هنگام نوشتن، و قلب «علاقه‌مندی‌ها» (۱۰ قوس ۱۴۰۵، الگو: علی‌بابا)
    بخش‌هایی که هنوز ساخته نشده (جستجو، سبد) خودکار «به‌زودی» نشان داده می‌شود و وقتی
    آدرس‌شان در مرحله‌های بعد ساخته شد، بی تغییر این فایل فعال می‌شود.
--}}
@props(['store'])
@php
    $deliveryText = $store->deliveryProvincesText();
    $hasSearch = Route::has('search');
    $hasCart = Route::has('cart.show');
    $customer = auth('customer')->user();
    $menu = app(\App\Services\CategoryMenu::class)->menu();
    $cartCount = $hasCart ? app(\App\Services\Cart\CartService::class)->count(request()) : 0;
    $unread = $customer ? $customer->unreadNotifications()->count() : 0;
    $lastAddress = $customer
        ? \App\Models\CustomerAddress::query()->where('customer_id', $customer->id)->with('province')->orderByDesc('last_used_at')->first()
        : null;
    $unreadText = \App\Support\Num::toFa((string) min($unread, 9)).($unread > 9 ? '+' : '');
    $bellLabel = $unread > 0 ? __('notifications.bell_unread', ['count' => \App\Support\Num::toFa((string) $unread)]) : __('notifications.bell');
@endphp

<header class="sticky top-0 z-40 border-b border-gray-200 bg-white">
    {{-- نوار خبر: تحویل فعلاً در کدام ولایت‌ها --}}
    @if ($deliveryText !== '')
        <div class="bg-navy-800 text-white">
            <p class="container-page flex items-center justify-center gap-2 py-1.5 text-center text-xs sm:text-sm">
                @svg('heroicon-o-truck', 'size-4 shrink-0 text-accent-400')
                <span>{{ __('store.header.delivery_notice', ['provinces' => $deliveryText]) }}</span>
            </p>
        </div>
    @endif

    {{-- ردیف ۱. در موبایل همه در یک خط (لوگو، جستجو، تماس) تا سربرگ چسپیده جای کمتری بگیرد --}}
    <div class="container-page flex items-center gap-3 py-2.5 md:gap-4 md:py-3">
        {{-- لوگو --}}
        <a href="{{ route('home') }}" class="flex shrink-0 items-center" aria-label="{{ $store->name() }}">
            <img src="{{ $store->logoUrl() }}" alt="{{ $store->name() }}" width="154" height="44"
                 class="h-8 w-auto sm:h-10 md:h-11" fetchpriority="high">
        </a>

        {{-- حساب و سبد (کمپیوتر) --}}
        <nav class="ms-auto hidden items-center gap-1 md:order-3 md:flex" aria-label="{{ __('store.nav.main') }}">
            @if ($customer)
                <a href="{{ route('account.notifications') }}" class="btn btn-outline relative border-transparent px-3" aria-label="{{ $bellLabel }}">
                    @svg('heroicon-o-bell', 'size-6')
                    @if ($unread > 0)
                        <span class="absolute -top-0.5 start-1 flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-xs font-bold text-white" aria-hidden="true">{{ $unreadText }}</span>
                    @endif
                </a>
                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                    <button type="button" class="btn btn-outline border-transparent px-3" @click="open = ! open" :aria-expanded="open" aria-haspopup="true">
                        @svg('heroicon-o-user', 'size-6')
                        <span class="max-w-32 truncate">{{ $customer->name }}</span>
                        @svg('heroicon-m-chevron-down', 'size-4 text-gray-400')
                    </button>
                    <div x-show="open" x-cloak x-transition.opacity
                         class="absolute end-0 top-full z-50 mt-1 w-56 overflow-hidden rounded-xl border border-gray-200 bg-white py-1 shadow-lg">
                        <a href="{{ route('account') }}" class="flex min-h-11 items-center gap-2 px-4 text-sm hover:bg-gray-50">
                            @svg('heroicon-o-user-circle', 'size-5 text-gray-400') {{ __('store.nav.my_account') }}
                        </a>
                        <a href="{{ route('account.orders') }}" class="flex min-h-11 items-center gap-2 px-4 text-sm hover:bg-gray-50">
                            @svg('heroicon-o-shopping-bag', 'size-5 text-gray-400') {{ __('customer.account.menu.orders') }}
                        </a>
                        <a href="{{ route('account.notifications') }}" class="flex min-h-11 items-center gap-2 px-4 text-sm hover:bg-gray-50">
                            @svg('heroicon-o-bell', 'size-5 text-gray-400') <span class="flex-1">{{ __('notifications.title') }}</span>
                            @if ($unread > 0)
                                <span class="rounded-full bg-red-600 px-1.5 text-xs font-bold text-white">{{ $unreadText }}</span>
                            @endif
                        </a>
                        <a href="{{ route('account.addresses') }}" class="flex min-h-11 items-center gap-2 px-4 text-sm hover:bg-gray-50">
                            @svg('heroicon-o-map-pin', 'size-5 text-gray-400') {{ __('customer.addresses.title') }}
                        </a>
                        <a href="{{ route('wishlist') }}" class="flex min-h-11 items-center gap-2 px-4 text-sm hover:bg-gray-50">
                            @svg('heroicon-o-heart', 'size-5 text-gray-400') {{ __('store.wishlist.link') }}
                        </a>
                        <a href="{{ $customer->seller ? route('seller.onboarding') : route('seller.landing') }}" class="flex min-h-11 items-center gap-2 px-4 text-sm hover:bg-gray-50">
                            @svg('heroicon-o-building-storefront', 'size-5 text-gray-400') {{ __('store.nav.seller_panel') }}
                        </a>
                        <form method="post" action="{{ route('logout') }}" class="border-t border-gray-100">
                            @csrf
                            <button type="submit" class="flex min-h-11 w-full items-center gap-2 px-4 text-sm text-red-700 hover:bg-red-50">
                                @svg('heroicon-o-arrow-right-on-rectangle', 'size-5') {{ __('store.nav.logout') }}
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn btn-outline px-3">
                    @svg('heroicon-o-arrow-left-on-rectangle', 'size-5')
                    <span>{{ __('store.nav.login') }}</span>
                </a>
            @endif

            {{-- علاقه‌مندی‌ها (در همین دستگاه) --}}
            <a href="{{ route('wishlist') }}" x-data class="btn btn-outline relative border-transparent px-3" aria-label="{{ __('store.wishlist.title') }}" title="{{ __('store.wishlist.title') }}">
                @svg('heroicon-o-heart', 'size-6')
                <span x-show="$store.wishlist.count > 0" x-cloak x-text="$fa(Math.min($store.wishlist.count, 99))"
                      class="absolute -top-0.5 start-1 flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-xs font-bold text-white" aria-hidden="true"></span>
            </a>

            <span class="mx-1 h-6 w-px bg-gray-200" aria-hidden="true"></span>

            @if ($hasCart)
                <a href="{{ route('cart.show') }}" class="btn btn-outline relative border-transparent px-3" aria-label="{{ __('store.nav.cart') }}@if ($cartCount > 0) — {{ __('cart.cart_count', ['count' => \App\Support\Num::toFa((string) $cartCount)]) }}@endif">
                    @svg('heroicon-o-shopping-cart', 'size-6')
                    @if ($cartCount > 0)
                        <span class="absolute -top-0.5 start-1 flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-xs font-bold text-white" aria-hidden="true">{{ \App\Support\Num::toFa((string) min($cartCount, 99)) }}</span>
                    @endif
                </a>
            @else
                <span class="btn cursor-not-allowed px-3 text-gray-300" aria-disabled="true" title="{{ __('store.nav.cart') }} — {{ __('store.header.soon') }}">
                    @svg('heroicon-o-shopping-cart', 'size-6')
                    <span class="sr-only">{{ __('store.nav.cart') }} ({{ __('store.header.soon') }})</span>
                </span>
            @endif
        </nav>

        {{-- زنگوله‌ی پیام‌ها در موبایل (مشتری واردشده) --}}
        @if ($customer)
            <a href="{{ route('account.notifications') }}" class="btn btn-outline relative order-last shrink-0 px-3 md:hidden" aria-label="{{ $bellLabel }}">
                @svg('heroicon-o-bell', 'size-5')
                @if ($unread > 0)
                    <span class="absolute -top-1.5 -start-1.5 flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-xs font-bold text-white ring-2 ring-white" aria-hidden="true">{{ $unreadText }}</span>
                @endif
            </a>
        @endif

        {{-- تماس سریع در موبایل (برای مشتری واردشده جایش را زنگوله می‌گیرد تا جستجو تنگ نشود؛
             تماس در دکمه‌ی شناور پشتیبانی و پاورقی هست) --}}
        @if ($store->telLink() && ! $customer)
            <a href="{{ $store->telLink() }}" class="btn btn-outline order-last shrink-0 px-3 md:hidden" aria-label="{{ __('store.header.call') }}">
                @svg('heroicon-o-phone', 'size-5')
            </a>
        @endif

        {{-- جستجو: با دکمه در کمپیوتر (الگو: علی‌بابا) و پیشنهاد هنگام نوشتن (دسته‌ها، اجناس با عکس و قیمت،
             جستجوهای اخیر همین دستگاه). بی جاوااسکریپت یک فورم ساده‌ی GET است. --}}
        <form action="{{ $hasSearch ? route('search') : '#' }}" method="get" role="search"
              class="relative min-w-0 flex-1 md:order-2 md:max-w-2xl"
              @if ($hasSearch)
                  x-data="searchSuggest(@js([
                      'url' => route('search.suggest'),
                      'searchUrl' => route('search'),
                      'initial' => is_string(request('q')) ? request('q') : '',
                      'headings' => ['recent' => __('store.suggest.recent'), 'category' => __('store.suggest.categories'), 'product' => __('store.suggest.products')],
                      'allText' => __('store.suggest.all', ['q' => '__Q__']),
                  ]))"
                  @submit="remember()" @click.outside="close()" @keydown.escape="close()"
              @endif>
            <label class="relative block">
                <span class="sr-only">{{ __('store.nav.search') }}</span>
                <span class="pointer-events-none absolute inset-y-0 start-3 flex items-center text-gray-400 md:start-4">
                    @svg('heroicon-o-magnifying-glass', 'size-5')
                </span>
                <input type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" autocomplete="off" maxlength="100"
                       placeholder="{{ __('store.header.search_placeholder', ['name' => $store->name()]) }}{{ $hasSearch ? '' : ' ('.__('store.header.soon').')' }}"
                       @disabled(! $hasSearch)
                       @if ($hasSearch)
                           x-ref="input" x-model="q" role="combobox" aria-autocomplete="list" aria-controls="bz-suggest"
                           :aria-expanded="open ? 'true' : 'false'" :aria-activedescendant="active >= 0 ? 'bz-suggest-' + active : null"
                           @input.debounce.250ms="fetch()" @focus="focus()"
                           @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter="enter($event)"
                       @endif
                       class="h-11 w-full rounded-xl border border-transparent bg-gray-100 ps-10 pe-4 text-sm placeholder:text-gray-500 focus:border-brand-600 focus:bg-white disabled:cursor-not-allowed disabled:opacity-80 md:h-12 md:rounded-full md:border-2 md:border-brand-600 md:bg-white md:ps-11 md:pe-32 md:focus:ring-4 md:focus:ring-brand-100">
                @if ($hasSearch)
                    <button type="submit" class="absolute inset-y-1 end-1 hidden items-center gap-1.5 rounded-full bg-brand-700 px-5 text-sm font-bold text-white transition-colors hover:bg-brand-800 md:inline-flex">
                        @svg('heroicon-o-magnifying-glass', 'size-5') {{ __('store.header.search_button') }}
                    </button>
                @endif
            </label>

            @if ($hasSearch)
                {{-- پیشنهادها (متن ساده با x-text) --}}
                <div x-show="open" x-cloak x-transition.opacity.duration.150ms id="bz-suggest" role="listbox" aria-label="{{ __('store.suggest.label') }}"
                     :style="top !== null ? 'top: ' + top + 'px' : ''"
                     :class="top !== null ? 'fixed inset-x-3' : 'absolute inset-x-0 top-full mt-2'"
                     class="z-50 max-h-[70vh] overflow-y-auto overscroll-contain rounded-2xl bg-white p-2 shadow-xl ring-1 ring-black/5">
                    <template x-for="(item, n) in items" :key="item.kind + '|' + item.url">
                        <div role="presentation">
                            <div x-show="n === 0 || items[n - 1].kind !== item.kind" class="flex items-center justify-between px-3 pt-2 pb-1">
                                <p class="text-xs font-bold text-gray-400" x-text="cfgHeading(item.kind)"></p>
                                <button type="button" x-show="item.kind === 'recent' && n === 0" @click="clearRecent()" class="text-xs text-gray-400 hover:text-red-700">{{ __('store.suggest.clear_recent') }}</button>
                            </div>
                            <a :id="'bz-suggest-' + n" role="option" :aria-selected="active === n ? 'true' : 'false'" :href="item.url"
                               @click="item.kind === 'recent' && remember(item.label)" @mouseenter="active = n"
                               :class="active === n ? 'bg-brand-50 text-brand-900' : 'text-gray-800'"
                               class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-1.5 text-sm">
                                <span x-show="item.kind === 'recent'" class="shrink-0 text-gray-400">@svg('heroicon-o-clock', 'size-5')</span>
                                <span x-show="item.kind === 'category'" class="shrink-0 text-brand-600">@svg('heroicon-o-squares-2x2', 'size-5')</span>
                                <span x-show="item.kind === 'product'" class="relative size-11 shrink-0 overflow-hidden rounded-lg bg-gray-100">
                                    <img x-show="item.image" :src="item.image" alt="" width="44" height="44" loading="lazy" class="size-full object-contain mix-blend-multiply">
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="line-clamp-1" x-text="item.label"></span>
                                    <span x-show="item.price" class="block text-xs font-bold text-gray-900" x-text="item.price"></span>
                                </span>
                            </a>
                        </div>
                    </template>
                    <p x-show="q.trim().length >= 2 && ! loading && items.length === 0" class="px-3 py-3 text-sm text-gray-500">{{ __('store.suggest.empty') }}</p>
                    <a x-show="all" :href="all" class="mt-1 flex min-h-11 items-center gap-1 rounded-xl px-3 text-sm font-bold text-brand-700 hover:bg-brand-50"
                       @click="remember()">
                        <span x-text="allLabel()"></span> @svg('heroicon-m-chevron-left', 'size-4 ltr:rotate-180')
                    </a>
                </div>
            @endif
        </form>
    </div>

    {{-- ردیف ۲: منوی دسته‌ها و لینک‌ها (فقط کمپیوتر و تبلت؛ در موبایل نوار پایین «دسته‌ها» دارد) --}}
    <div class="container-page hidden items-center gap-1 text-sm md:flex">
        <x-storefront.mega-menu :menu="$menu" />

        <span class="mx-2 h-5 w-px bg-gray-200" aria-hidden="true"></span>

        <a href="{{ route('seller.landing') }}"
           class="inline-flex min-h-11 items-center gap-1.5 border-b-2 px-2 font-medium {{ request()->routeIs('seller.*') ? 'border-accent-500 text-navy-800' : 'border-transparent text-gray-600 hover:text-navy-800' }}">
            @svg('heroicon-o-building-storefront', 'size-5 text-accent-600')
            {{ __('seller.nav_link') }}
        </a>

        {{-- سمت چپ: «تحویل به …» آخرین آدرس مشتری (مثل دیجی‌کالا)؛ با زدن، «آدرس‌های من» --}}
        @if ($lastAddress)
            <a href="{{ route('account.addresses') }}" class="ms-auto inline-flex min-h-11 max-w-sm items-center gap-1.5 text-xs text-gray-600 hover:text-brand-700"
               title="{{ $lastAddress->summary() }}">
                @svg('heroicon-o-map-pin', 'size-5 shrink-0')
                <span class="truncate">{{ __('store.header.deliver_to_address', ['address' => $lastAddress->summary()]) }}</span>
            </a>
        @elseif ($deliveryText !== '')
            <span class="ms-auto inline-flex items-center gap-1.5 text-xs text-gray-500">
                @svg('heroicon-o-map-pin', 'size-4')
                {{ __('store.header.delivery_to', ['provinces' => $deliveryText]) }}
            </span>
        @endif
    </div>
</header>
