{{--
    پاورقی به الگوی دیجی‌کالا (۷ قوس ۱۴۰۵، خواست صاحب پروژه). همه از تنظیمات و صفحه‌های پنل می‌آید.

    کمپیوتر: لوگو + خط پشتیبانی | «بازگشت به بالا» ← ردیف امکانات ← سه ستون لینک + شبکه‌های اجتماعی
             ← نوار «بازارک را مثل اپ نصب کنید» ← حق نشر.
    موبایل:  «رفتن به بالا» ← ردیف «تماس با پشتیبانی» و «اپ بازارک» ← سه بخش باز و بسته (details)
             ← امکانات ← شبکه‌های اجتماعی ← حق نشر.

    ردیف امکانات **فقط چیزهای واقعی** را می‌گوید (تحویل در ولایت‌های فعال، پرداخت هنگام تحویل اگر روشن است،
    تحویل حضوری اگر روشن است، خرید بی ثبت‌نام، واتساپ اگر شماره دارد). «ضمانت اصل بودن» یا «۷ روز برگشت»
    تا صاحب پروژه قاعده‌اش را نگذاشته نوشته نمی‌شود.
--}}
@props(['store'])
@php
    $pages = collect($store->footerPages());
    $supportLink = $store->telLink() ?? $store->whatsappLink();
    $provinces = $store->deliveryProvincesText();
    $social = $store->socialLinks();

    $features = array_values(array_filter([
        $provinces !== '' ? ['icon' => 'heroicon-o-truck', 'text' => __('store.footer.features.delivery', ['provinces' => $provinces])] : null,
        \App\Models\PaymentMethod::query()->active()->where('code', 'cod')->exists()
            ? ['icon' => 'heroicon-o-banknotes', 'text' => __('store.footer.features.cod')] : null,
        $store->pickupEnabled() && $store->pickupAddress() ? ['icon' => 'heroicon-o-building-storefront', 'text' => __('store.footer.features.pickup')] : null,
        ['icon' => 'heroicon-o-user', 'text' => __('store.footer.features.guest')],
        $store->whatsappLink() ? ['icon' => 'heroicon-o-chat-bubble-left-right', 'text' => __('store.footer.features.whatsapp')] : null,
    ]));

    // سه ستون: لینک‌های ثابت سایت + صفحه‌های پنل هر ستون (به ترتیب «ترتیب» پنل)
    $groups = [
        'about' => array_merge(
            $pages->where('group', 'about')->values()->all(),
            [
                ['title' => __('store.footer.sell'), 'url' => route('seller.landing')],
                ['title' => __('store.footer.commissions'), 'url' => route('seller.commissions')],
            ],
        ),
        'service' => array_merge(
            [
                ['title' => __('checkout.track.title'), 'url' => route('order.track')],
                ['title' => __('customer.account.menu.orders'), 'url' => route('account.orders')],
                // علاقه‌مندی‌ها (۱۰ قوس ۱۴۰۵؛ در همین دستگاه)
                ['title' => __('store.wishlist.link'), 'url' => route('wishlist')],
            ],
            $pages->where('group', 'service')->values()->all(),
        ),
        'guide' => array_merge(
            $pages->where('group', 'guide')->values()->all(),
            [['title' => __('store.footer.categories'), 'url' => route('categories')]],
        ),
    ];
@endphp

<footer class="border-t border-gray-200 bg-white pb-28 md:pb-0">
    <div class="container-page pt-6 md:pt-10">
        {{-- رفتن به بالا (موبایل: وسط؛ کمپیوتر: کنار لوگو) --}}
        <div class="flex justify-center md:hidden">
            <button type="button" x-data x-on:click="window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"
                    class="btn min-h-11 rounded-full bg-gray-100 px-5 text-sm font-bold text-gray-700 hover:bg-gray-200">
                {{ __('store.footer.back_to_top') }} @svg('heroicon-m-chevron-up', 'size-4')
            </button>
        </div>

        <div class="hidden items-start justify-between gap-6 md:flex">
            <div>
                <img src="{{ $store->logoUrl() }}" alt="{{ $store->name() }}" width="160" height="44" class="h-11 w-auto" loading="lazy">
                <p class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-gray-600">
                    @if ($store->telLink())
                        <a href="{{ $store->telLink() }}" class="hover:text-brand-700">{{ __('store.footer.support_phone') }}: <span dir="ltr">{{ $store->phoneDisplay() }}</span></a>
                    @endif
                    @if ($store->whatsappLink())
                        <span class="text-gray-300" aria-hidden="true">|</span>
                        <a href="{{ $store->whatsappLink() }}" target="_blank" rel="noopener" class="hover:text-brand-700">{{ __('store.footer.whatsapp') }}: <span dir="ltr">{{ $store->whatsappDisplay() }}</span></a>
                    @endif
                    @if ($store->supportHours())
                        <span class="text-gray-300" aria-hidden="true">|</span>
                        <span>{{ $store->supportHours() }}</span>
                    @endif
                    @unless ($store->hasContact())
                        <span>{{ __('store.footer.no_contact') }}</span>
                    @endunless
                </p>
            </div>
            <button type="button" x-data x-on:click="window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"
                    class="btn btn-outline shrink-0 text-sm text-gray-600">
                {{ __('store.footer.back_to_top') }} @svg('heroicon-m-chevron-up', 'size-4')
            </button>
        </div>

        {{-- موبایل: تماس با پشتیبانی + اپ بازارک --}}
        <div class="mt-5 divide-y divide-gray-100 md:hidden">
            @if ($supportLink)
                <div class="flex items-center gap-3 py-3">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-700">
                        @svg('heroicon-o-phone', 'size-5')
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-gray-900">{{ __('store.footer.support') }}</p>
                        <p class="text-xs text-gray-500">{{ $store->supportHours() ?? ($store->phoneDisplay() ?? $store->whatsappDisplay()) }}</p>
                    </div>
                    <a href="{{ $supportLink }}" @if (str_starts_with($supportLink, 'http')) target="_blank" rel="noopener" @endif
                       class="btn min-h-10 shrink-0 rounded-full bg-gray-100 px-4 text-sm font-bold text-gray-800 hover:bg-gray-200">
                        {{ __('store.footer.call') }}
                    </a>
                </div>
            @endif
            <x-storefront.install-app variant="row" />
        </div>

        {{-- ردیف امکانات --}}
        @if ($features !== [])
            <ul class="mt-6 grid grid-cols-2 gap-x-3 gap-y-5 border-y border-gray-100 py-6 sm:grid-cols-3 md:mt-8 md:flex md:justify-between md:border-0 md:py-4">
                @foreach ($features as $feature)
                    <li class="flex flex-col items-center gap-2 text-center text-xs leading-5 text-gray-700 md:text-sm">
                        <span class="flex size-14 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                            @svg($feature['icon'], 'size-7')
                        </span>
                        {{ $feature['text'] }}
                    </li>
                @endforeach
            </ul>
        @endif

        {{-- ستون‌ها: موبایل باز و بسته، کمپیوتر چهار ستون --}}
        <div class="md:hidden">
            @foreach ($groups as $key => $links)
                @if ($links !== [])
                    <details class="group border-b border-gray-100">
                        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between font-bold text-gray-900 [&::-webkit-details-marker]:hidden">
                            {{ __('store.footer.groups.'.$key) }}
                            @svg('heroicon-m-chevron-down', 'size-5 text-gray-500 transition group-open:rotate-180')
                        </summary>
                        <ul class="pb-3 text-sm text-gray-600">
                            @foreach ($links as $link)
                                <li><a href="{{ $link['url'] }}" class="flex min-h-11 items-center hover:text-brand-700">{{ $link['title'] }}</a></li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            @endforeach
        </div>

        <div class="hidden gap-8 py-8 md:grid md:grid-cols-4">
            @foreach ($groups as $key => $links)
                <section>
                    @if ($links !== [])
                        <h2 class="mb-3 font-bold text-gray-900">{{ __('store.footer.groups.'.$key) }}</h2>
                        <ul class="space-y-1 text-sm text-gray-600">
                            @foreach ($links as $link)
                                <li><a href="{{ $link['url'] }}" class="inline-flex min-h-10 items-center hover:text-brand-700">{{ $link['title'] }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach

            <section>
                @if ($social !== [])
                    <h2 class="mb-3 font-bold text-gray-900">{{ __('store.footer.follow') }}</h2>
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($social as $link)
                            <li>
                                <a href="{{ $link['url'] }}" target="_blank" rel="noopener" aria-label="{{ __('admin.settings.social.'.$link['key']) }}"
                                   class="flex size-11 items-center justify-center rounded-full text-gray-500 hover:bg-gray-100 hover:text-brand-700">
                                    <x-storefront.social-icon :name="$link['key']" class="size-7" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($store->address())
                    <p class="mt-4 flex items-start gap-2 text-sm leading-7 text-gray-600">
                        @svg('heroicon-o-map-pin', 'mt-1 size-5 shrink-0 text-gray-400')
                        <span>{{ $store->address() }}</span>
                    </p>
                @endif
                @if ($store->email())
                    <a href="mailto:{{ $store->email() }}" class="mt-1 inline-flex min-h-10 items-center gap-2 text-sm text-gray-600 hover:text-brand-700">
                        @svg('heroicon-o-envelope', 'size-5 text-gray-400') <span dir="ltr">{{ $store->email() }}</span>
                    </a>
                @endif
            </section>
        </div>

        {{-- موبایل: شبکه‌های اجتماعی و آدرس --}}
        <div class="py-5 md:hidden">
            @if ($social !== [])
                <ul class="flex flex-wrap justify-center gap-2">
                    @foreach ($social as $link)
                        <li>
                            <a href="{{ $link['url'] }}" target="_blank" rel="noopener" aria-label="{{ __('admin.settings.social.'.$link['key']) }}"
                               class="flex size-11 items-center justify-center rounded-full text-gray-500 hover:bg-gray-100">
                                <x-storefront.social-icon :name="$link['key']" class="size-7" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($store->address())
                <p class="mt-3 flex items-start justify-center gap-2 text-center text-sm leading-7 text-gray-600">
                    @svg('heroicon-o-map-pin', 'mt-1 size-5 shrink-0 text-gray-400')
                    <span>{{ $store->address() }}</span>
                </p>
            @endif
        </div>

        {{-- کمپیوتر: نوار «مثل اپ نصب کنید» --}}
        <x-storefront.install-app variant="band" class="mb-6 hidden md:block" />
    </div>

    <div class="border-t border-gray-100">
        <p class="container-page py-4 text-center text-xs leading-6 text-gray-500">
            @if ($store->tagline())
                <span class="block">{{ $store->name() }}؛ {{ $store->tagline() }}</span>
            @endif
            {{ __('store.footer.rights', ['name' => $store->name()]) }}
        </p>
    </div>
</footer>
