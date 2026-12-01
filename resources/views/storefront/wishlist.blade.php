{{--
    علاقه‌مندی‌ها (۱۰ قوس ۱۴۰۵). فهرست در همین دستگاه (localStorage) ذخیره می‌شود: بی حساب، بی جدول تازه.
    کارت‌ها از /products/cards (همان قاعده‌ی دیده شدن؛ جنسی که دیگر فروخته نمی‌شود خودکار کنار می‌رود).
--}}
@extends('storefront.layouts.app')

@section('title', __('store.wishlist.title'))
@section('description', __('store.wishlist.meta_description', ['name' => $store->name()]))
@push('head')<meta name="robots" content="noindex,follow">@endpush

@section('content')
    <div class="container-page py-6 md:py-8"
         x-data="cardRow({ list: 'wishlist', url: @js(route('products.cards')), live: true })">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="flex items-center gap-2 text-xl font-bold text-gray-900 md:text-2xl">
                @svg('heroicon-s-heart', 'size-7 text-red-600') {{ __('store.wishlist.title') }}
            </h1>
            <button type="button" x-show="filled" x-cloak @click="clear()" class="btn btn-outline">
                @svg('heroicon-o-trash', 'size-5') {{ __('store.wishlist.clear') }}
            </button>
        </div>
        <p class="mt-2 flex items-center gap-1.5 text-xs text-gray-500">
            @svg('heroicon-o-device-phone-mobile', 'size-4') {{ __('store.wishlist.device_note') }}
        </p>

        <noscript>
            <p class="alert alert-warning mt-4">{{ __('store.wishlist.no_js') }}</p>
        </noscript>

        <p x-show="loading" x-cloak class="mt-6 text-sm text-gray-500" role="status">{{ __('store.wishlist.loading') }}</p>

        <div x-show="! loading && ! filled" x-cloak class="card mt-6 p-8 text-center">
            @svg('heroicon-o-heart', 'mx-auto size-12 text-gray-300')
            <h2 class="mt-3 font-bold text-gray-900">{{ __('store.wishlist.empty_heading') }}</h2>
            <p class="mx-auto mt-2 max-w-md text-sm leading-7 text-gray-500">{{ __('store.wishlist.empty_text') }}</p>
            <a href="{{ route('search') }}" class="btn btn-primary mt-4">{{ __('store.wishlist.browse') }}</a>
        </div>

        <ul x-ref="list" x-show="filled" x-cloak class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5"></ul>

        @include('storefront.partials.recently-viewed')
    </div>
@endsection
