{{--
    «نگاه سریع» (۱۰ قوس ۱۴۰۵، الگو: علی‌بابا): تکه‌ی HTML که در پنجره‌ی روی صفحه گذاشته می‌شود
    (components/storefront/quick-view). همان گالری، انتخاب نوع، قیمت و فورم سبدِ صفحه‌ی جنس؛
    «افزودن به سبد» همان آدرس cart.add است (منطق سبد و تسویه دست نخورده).
--}}
@inject('store', 'App\Services\StoreInfo')
@php
    $name = $product->tr('name');
    $current = $data['current'];
    $short = trim(strip_tags($product->tr('short_description')));
    $whatsapp = $store->whatsappLink($name.' — '.$product->url());
    $sellerVerified = $product->seller !== null && $product->seller->status === \App\Enums\SellerStatus::Approved && $product->seller->approved_at !== null;
@endphp

<div x-data="productPicker(@js($data['picker']))" class="grid gap-5 md:grid-cols-2 md:gap-6">
    {{-- موبایل: گالری کوچک‌تر تا قیمت و «افزودن به سبد» بی اسکرول زیاد دیده شود --}}
    <div class="mx-auto w-full max-w-[16rem] min-w-0 sm:max-w-xs md:max-w-none">
        @include('storefront.products.partials.gallery', ['images' => $data['images'], 'current' => $current, 'eager' => false, 'sizes' => '(min-width: 768px) 26rem, 90vw'])
    </div>

    <div class="min-w-0">
        @if ($product->brand)
            <p class="text-sm font-medium text-brand-700" dir="auto">{{ $product->brand->name }}</p>
        @endif
        <div class="mt-1 flex items-start gap-3 md:pe-10">
            <h2 id="quick-view-title" class="flex-1 text-lg leading-8 font-bold text-gray-900 md:text-xl">
                <a href="{{ $product->url() }}" class="hover:text-brand-700">{{ $name }}</a>
            </h2>
            @include('storefront.products.partials.wishlist-button', ['productId' => $product->id, 'name' => $name])
        </div>
        <p class="mt-1 flex flex-wrap items-center gap-1 text-xs text-gray-500">
            {{ __('store.product.sold_by') }}: <strong class="text-gray-700">{{ $product->seller?->store_name ?: $store->name() }}</strong>
            @if ($sellerVerified)
                <span class="inline-flex items-center gap-0.5 font-bold text-sky-700" title="{{ __('store.card.verified_help') }}">@svg('heroicon-s-check-badge', 'size-4') {{ __('store.product.verified_seller') }}</span>
            @endif
        </p>

        @include('storefront.products.partials.price-box', ['current' => $current, 'range' => $data['range']])
        @include('storefront.products.partials.variant-options', ['groups' => $data['groups']])
        @include('storefront.products.partials.buy-form', ['current' => $current, 'qtyId' => 'quick-qty-'.$product->id, 'whatsapp' => $whatsapp])

        @if ($short !== '')
            <p class="mt-4 line-clamp-3 text-sm leading-7 text-gray-600">{{ $short }}</p>
        @endif

        @if ($specs !== [])
            <h3 class="mt-4 text-sm font-bold text-gray-900">{{ __('store.quick.specs') }}</h3>
            <dl class="mt-1 divide-y divide-gray-100 text-sm">
                @foreach ($specs as $spec)
                    <div class="flex gap-4 py-2">
                        <dt class="w-2/5 shrink-0 text-gray-500">{{ $spec['name'] }}</dt>
                        <dd class="font-medium text-gray-900">{{ $spec['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif

        <a href="{{ $product->url() }}" class="mt-4 inline-flex min-h-11 items-center gap-1 text-sm font-bold text-brand-700 hover:underline">
            {{ __('store.quick.full_page') }} @svg('heroicon-m-chevron-left', 'size-4 ltr:rotate-180')
        </a>
    </div>
</div>
