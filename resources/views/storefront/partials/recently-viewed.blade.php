{{--
    «بازدیدهای اخیر شما» (۱۰ قوس ۱۴۰۵): شناسه‌ها در همین دستگاه (localStorage) و کارت‌ها از /products/cards
    (همان قاعده‌ی دیده شدن). اگر چیزی نبود یا جاوااسکریپت خاموش است، هیچ چیز دیده نمی‌شود.
    ورودی: $exclude (شناسه‌ی جنسی که همین حالا باز است؛ اختیاری)
--}}
<section x-data="cardRow({ list: 'recent', exclude: {{ (int) ($exclude ?? 0) }}, url: @js(route('products.cards')) })"
         x-show="filled" x-cloak class="{{ $class ?? 'mt-8' }}" aria-labelledby="recent-heading">
    <div class="mb-3 flex items-center justify-between gap-3">
        <h2 id="recent-heading" class="flex items-center gap-2 text-lg font-bold text-gray-900">
            @svg('heroicon-o-clock', 'size-6 text-brand-600') {{ __('store.recent.heading') }}
        </h2>
        <button type="button" @click="clear()" class="inline-flex min-h-11 items-center px-2 text-sm text-gray-500 hover:text-red-700">{{ __('store.recent.clear') }}</button>
    </div>
    <ul x-ref="list" class="flex snap-x gap-3 overflow-x-auto pb-2 [scrollbar-width:thin] [&>li]:w-40 [&>li]:shrink-0 [&>li]:snap-start sm:[&>li]:w-48"></ul>
</section>
