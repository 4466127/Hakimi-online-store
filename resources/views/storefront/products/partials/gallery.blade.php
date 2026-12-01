{{--
    گالری عکس جنس (صفحه‌ی جنس و «نگاه سریع»): عکس بزرگ، دکمه‌های قبلی/بعدی، کشیدن با انگشت در موبایل،
    کلیدهای جهت، عکس‌های کوچک، و در کمپیوتر بزرگ‌نمایی زیر موس (نسخه‌ی ۱۲۰۰ پیکسل فقط هنگام بزرگ‌نمایی
    دانلود می‌شود). «حرکت کمتر» دستگاه رعایت می‌شود. باید داخل x-data="productPicker(...)" باشد (نشان تخفیف).

    ورودی: $images (ProductPage::images)، $current (نوع پیش‌فرض)، $eager (عکس اول بی lazy)، $sizes
--}}
@php
    $eager = $eager ?? true;
    $sizes = $sizes ?? '(min-width: 768px) 34rem, 94vw';
    $total = count($images);
    $fa = fn (int $n): string => \App\Support\Num::toFa((string) $n);
@endphp

<div x-data="gallery({{ $total }})" @keydown.left.prevent="rtl ? next() : prev()" @keydown.right.prevent="rtl ? prev() : next()">
    <div class="relative aspect-square overflow-hidden rounded-xl bg-white"
         @touchstart.passive="touchStart($event)" @touchend.passive="touchEnd($event)"
         @mousemove="zoomMove($event)" @mouseleave="zoomOut()"
         :class="zoomable ? 'cursor-zoom-in' : ''"
         @if ($total > 1) tabindex="0" role="group" aria-roledescription="carousel" aria-label="{{ __('store.card.images', ['n' => $fa($total)]) }}" @endif>
        @forelse ($images as $n => $img)
            <picture class="absolute inset-0 size-full" x-show="i === {{ $n }}" @if ($n > 0) x-cloak @endif>
                @if ($img['avif'] !== '')
                    <source type="image/avif" srcset="{{ $img['avif'] }}" sizes="{{ $sizes }}" :sizes="zoom ? '72rem' : @js($sizes)">
                @endif
                <img src="{{ $img['url'] }}" srcset="{{ $img['srcset'] }}" sizes="{{ $sizes }}" :sizes="zoom ? '72rem' : @js($sizes)"
                     width="{{ $img['width'] ?: 600 }}" height="{{ $img['height'] ?: 600 }}" alt="{{ $img['alt'] }}"
                     @if ($n === 0 && $eager) fetchpriority="high" @else loading="lazy" @endif decoding="async"
                     :style="zoom ? 'transform-origin: ' + origin : ''"
                     :class="zoom ? 'scale-[2.2]' : ''"
                     class="size-full object-contain transition-transform duration-200 ease-out motion-reduce:transition-none">
            </picture>
        @empty
            <div class="flex size-full items-center justify-center text-gray-300" aria-hidden="true">@svg('heroicon-o-photo', 'size-20')</div>
        @endforelse

        <span x-show="current && current.badge" @if (! ($current['badge'] ?? null)) x-cloak @endif
              x-text="current ? current.badge : ''"
              class="pointer-events-none absolute start-2 top-2 rounded-full bg-red-600 px-2.5 py-1 text-sm font-bold text-white">{{ $current['badge'] ?? '' }}</span>

        @if ($total > 1)
            {{-- قبلی / بعدی (در موبایل هم؛ کشیدن با انگشت هم کار می‌کند) --}}
            <button type="button" @click.stop="prev()" aria-label="{{ __('store.product.prev_image') }}"
                    class="absolute start-2 top-1/2 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-gray-800 shadow ring-1 ring-black/5 hover:bg-white">
                @svg('heroicon-m-chevron-right', 'size-5 ltr:rotate-180')
            </button>
            <button type="button" @click.stop="next()" aria-label="{{ __('store.product.next_image') }}"
                    class="absolute end-2 top-1/2 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-gray-800 shadow ring-1 ring-black/5 hover:bg-white">
                @svg('heroicon-m-chevron-left', 'size-5 ltr:rotate-180')
            </button>
            <p class="pointer-events-none absolute end-2 bottom-2 rounded-full bg-black/50 px-2 text-xs leading-6 text-white" aria-live="polite">
                <span x-text="fa(i + 1)">{{ $fa(1) }}</span> / {{ $fa($total) }}
            </p>
        @endif
    </div>

    @if ($total > 1)
        <ul class="mt-3 flex gap-2 overflow-x-auto pb-1 [scrollbar-width:thin]">
            @foreach ($images as $n => $img)
                <li class="shrink-0">
                    <button type="button" @click="go({{ $n }})" @mouseenter="hoverThumb({{ $n }})" :aria-current="i === {{ $n }}"
                            :class="i === {{ $n }} ? 'border-brand-600 ring-2 ring-brand-100' : 'border-gray-200 hover:border-gray-400'"
                            class="block size-16 overflow-hidden rounded-xl border-2 bg-white transition-colors"
                            aria-label="{{ __('store.product.show_image', ['n' => $fa($n + 1)]) }}">
                        <img src="{{ $img['thumb'] }}" alt="" width="64" height="64" loading="lazy" class="size-full object-contain">
                    </button>
                </li>
            @endforeach
        </ul>
    @endif
</div>
