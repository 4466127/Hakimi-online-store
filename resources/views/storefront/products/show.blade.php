{{--
    صفحه‌ی جنس (الگو: دیجی‌کالا؛ گالری و کارت‌ها از علی‌بابا، ۱۰ قوس ۱۴۰۵): مسیر صفحه، گالری (ورق زدن، کشیدن با
    انگشت، بزرگ‌نمایی زیر موس)، انتخاب نوع (سایز/رنگ) با Alpine، قیمت دقیق نوع و بازه‌ی قیمت نوع‌ها، موجودی،
    سفارش در واتساپ، مشخصات، توضیحات، جنس مرتبط و بازدیدهای اخیر. قیمت‌ها از سرور فرمت شده می‌آید.
    گالری، انتخاب نوع، قیمت و فورم سبد در products/partials است و «نگاه سریع» هم همان‌ها را دارد.
--}}
@extends('storefront.layouts.app')

@php
    $name = $product->tr('name');
    $current = $data['current'];
    $short = trim(strip_tags($product->tr('short_description')));
    $descriptionText = trim($product->tr('description'));
    $images = $data['images'];
    $deliveryText = $store->deliveryProvincesText();
    $firstWhatsapp = $store->whatsappLink($name.' — '.$product->url());
    $sellerVerified = $product->seller !== null && $product->seller->status === \App\Enums\SellerStatus::Approved && $product->seller->approved_at !== null;
@endphp

@section('title', $product->tr('meta_title') ?: $name)
@section('description', $product->tr('meta_description') ?: ($short !== '' ? $short : $name.' — '.$store->name()))
@section('canonical', $product->url())
@section('ogType', 'product')
@if ($images !== [])
    @section('ogImage', $images[0]['url'])
@endif
@push('head')
    @if ($preview)<meta name="robots" content="noindex">@endif
    <script type="application/ld+json">{!! json_encode($data['jsonLd'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
    <div class="container-page py-4 md:py-8" x-data="productPicker(@js($data['picker']))"
         @unless ($preview) x-init="$store.recent.add({{ $product->id }})" @endunless>
        @if ($preview)
            <p class="alert alert-warning mb-4" role="status">{{ __('store.product.preview', ['status' => $product->statusLabel()]) }}</p>
        @endif
        <x-storefront.flash />

        {{-- مسیر صفحه --}}
        <nav aria-label="{{ __('store.categories.breadcrumb') }}" class="mb-4 text-xs text-gray-500">
            <ol class="flex flex-wrap items-center gap-1">
                <li><a href="{{ route('home') }}" class="hover:text-brand-700">{{ __('store.nav.home') }}</a></li>
                @foreach ($ancestors as $ancestor)
                    <li class="flex items-center gap-1">
                        @svg('heroicon-m-chevron-left', 'size-3')
                        <a href="{{ $ancestor->url() }}" class="hover:text-brand-700">{{ $ancestor->tr('name') }}</a>
                    </li>
                @endforeach
                <li class="flex items-center gap-1">
                    @svg('heroicon-m-chevron-left', 'size-3')
                    <a href="{{ $category->url() }}" class="hover:text-brand-700">{{ $category->tr('name') }}</a>
                </li>
            </ol>
        </nav>

        <div class="grid gap-6 md:grid-cols-2 md:items-start">
            {{-- گالری --}}
            <div class="card p-3">
                @include('storefront.products.partials.gallery', ['images' => $images, 'current' => $current])
            </div>

            {{-- معلومات و خرید --}}
            <div>
                @if ($product->brand)
                    <a href="{{ route('search', ['q' => $product->brand->name]) }}" class="text-sm font-medium text-brand-700 hover:underline" dir="auto">{{ $product->brand->name }}</a>
                @endif
                <div class="mt-1 flex items-start gap-3">
                    <h1 class="flex-1 text-xl leading-9 font-bold text-gray-900 md:text-2xl">{{ $name }}</h1>
                    @unless ($preview)
                        @include('storefront.products.partials.wishlist-button', ['productId' => $product->id, 'name' => $name])
                    @endunless
                </div>
                @if ($short !== '')
                    <p class="mt-2 text-sm leading-7 text-gray-600">{{ $short }}</p>
                @endif

                {{-- انتخاب نوع --}}
                @include('storefront.products.partials.variant-options', ['groups' => $data['groups']])

                {{-- قیمت --}}
                @include('storefront.products.partials.price-box', ['current' => $current, 'range' => $data['range']])

                {{-- خرید (همان فورم سبد) --}}
                @include('storefront.products.partials.buy-form', ['current' => $current, 'qtyId' => 'add-qty', 'whatsapp' => $firstWhatsapp])

                {{-- اعتماد: فروشنده، تحویل، پرداخت --}}
                <ul class="mt-5 space-y-3 text-sm text-gray-700">
                    <li class="flex items-start gap-2">
                        @svg('heroicon-o-building-storefront', 'mt-0.5 size-5 shrink-0 text-gray-400')
                        <span>{{ __('store.product.sold_by') }}: <strong>{{ $product->seller?->store_name ?: $store->name() }}</strong>
                            @if ($sellerVerified)
                                <span class="ms-1 inline-flex items-center gap-0.5 text-xs font-bold text-sky-700" title="{{ __('store.card.verified_help') }}">
                                    @svg('heroicon-s-check-badge', 'size-4') {{ __('store.product.verified_seller') }}
                                </span>
                            @endif
                        </span>
                    </li>
                    @if ($deliveryText !== '')
                        <li class="flex items-start gap-2">
                            @svg('heroicon-o-truck', 'mt-0.5 size-5 shrink-0 text-gray-400')
                            <span>{{ __('store.product.delivery', ['provinces' => $deliveryText]) }}</span>
                        </li>
                    @endif
                    @if ($store->pickupEnabled())
                        <li class="flex items-start gap-2">
                            @svg('heroicon-o-map-pin', 'mt-0.5 size-5 shrink-0 text-gray-400')
                            <span>{{ __('store.product.pickup') }} <span class="text-gray-500">({{ $store->pickupAddress() }})</span>@if ($store->pickupNote()) <span class="block text-xs text-gray-500">{{ $store->pickupNote() }}</span>@endif</span>
                        </li>
                    @endif
                    <li class="flex items-start gap-2">
                        @svg('heroicon-o-banknotes', 'mt-0.5 size-5 shrink-0 text-gray-400')
                        <span>{{ __('store.product.cod') }}</span>
                    </li>
                </ul>
            </div>
        </div>

        {{-- توضیحات و مشخصات --}}
        @if ($descriptionText !== '' || $specs !== [])
            <div class="mt-8 grid gap-6 lg:grid-cols-2 lg:items-start">
                @if ($descriptionText !== '')
                    <section class="card p-5 md:p-6">
                        <h2 class="mb-3 text-lg font-bold text-gray-900">{{ __('store.product.description') }}</h2>
                        <div class="text-sm leading-8 text-gray-700">{!! nl2br(e($descriptionText)) !!}</div>
                    </section>
                @endif
                @if ($specs !== [])
                    <section class="card p-5 md:p-6">
                        <h2 class="mb-3 text-lg font-bold text-gray-900">{{ __('store.product.specs') }}</h2>
                        <dl class="divide-y divide-gray-100 text-sm">
                            @foreach ($specs as $spec)
                                <div class="flex gap-4 py-2.5">
                                    <dt class="w-2/5 shrink-0 text-gray-500">{{ $spec['name'] }}</dt>
                                    <dd class="font-medium text-gray-900">{{ $spec['value'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif
            </div>
        @endif

        {{-- جنس مرتبط --}}
        @if ($related->isNotEmpty())
            <section class="mt-8">
                <h2 class="mb-3 text-lg font-bold text-gray-900">{{ __('store.product.related') }}</h2>
                <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5">
                    @foreach ($related as $item)
                        <li><x-storefront.product-card :product="$item" /></li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- بازدیدهای اخیر (در همین دستگاه؛ خود همین جنس نه) --}}
        @unless ($preview)
            @include('storefront.partials.recently-viewed', ['exclude' => $product->id])
        @endunless
    </div>
@endsection
