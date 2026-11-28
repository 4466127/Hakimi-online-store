{{--
    «افزودن بازارک به صفحه‌ی موبایل» (اپ وب؛ ۷ قوس ۱۴۰۵). سه شکل:
      - row:  ردیف پاورقی موبایل (آیکون، عنوان، دکمه‌ی «افزودن»)
      - band: نوار سرمه‌ای پایین پاورقی کمپیوتر
      - card: کارت شناور بالای نوار پایین موبایل (صفحه‌ی اصلی؛ با «×» برای همیشه بسته می‌شود)
    اگر مرورگر پنجره‌ی نصب بدهد، همان باز می‌شود؛ وگرنه راهنمای قدم‌به‌قدم (آیفون/اندروید/کمپیوتر).
    وقتی سایت همین حالا مثل اپ باز است، هیچ‌کدام دیده نمی‌شود.
--}}
@props(['variant' => 'row'])
@inject('store', 'App\Services\StoreInfo')

<div x-data="installApp(@js($variant === 'card' ? 'bz-install-card' : null))" x-show="visible" x-cloak {{ $attributes }}>
    @if ($variant === 'row')
        <div class="flex items-center gap-3 py-3">
            <img src="{{ $store->iconUrl() }}" alt="" width="44" height="44" class="size-11 shrink-0 rounded-full bg-brand-50 p-1.5" loading="lazy">
            <div class="min-w-0 flex-1">
                <p class="font-bold text-gray-900">{{ __('store.app.title') }}</p>
                <p class="text-xs text-gray-500">{{ __('store.app.subtitle') }}</p>
            </div>
            <button type="button" x-on:click="install()" class="btn min-h-10 shrink-0 rounded-full bg-gray-100 px-4 text-sm font-bold text-gray-800 hover:bg-gray-200">
                {{ __('store.app.add') }}
            </button>
        </div>
    @elseif ($variant === 'band')
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-navy-800 px-6 py-4 text-white">
            <div class="flex items-center gap-3">
                <img src="{{ $store->iconUrl() }}" alt="" width="48" height="48" class="size-12 rounded-xl bg-white p-1.5" loading="lazy">
                <div>
                    <p class="text-lg font-bold">{{ __('store.app.band_title') }}</p>
                    <p class="text-sm text-white/75">{{ __('store.app.band_text') }}</p>
                </div>
            </div>
            <button type="button" x-on:click="install()" class="btn btn-accent">
                @svg('heroicon-o-arrow-down-tray', 'size-5') {{ __('store.app.install') }}
            </button>
        </div>
    @else
        <div class="flex items-center gap-3 rounded-2xl bg-white py-2 ps-3 pe-1 shadow-lg ring-1 ring-gray-100">
            <img src="{{ $store->iconUrl() }}" alt="" width="40" height="40" class="size-10 shrink-0 rounded-full bg-brand-50 p-1.5">
            <button type="button" x-on:click="install()" class="flex min-h-11 min-w-0 flex-1 items-center gap-2 text-start">
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-bold text-gray-900">{{ __('store.app.title') }}</span>
                    <span class="block truncate text-xs text-gray-500">{{ __('store.app.subtitle') }}</span>
                </span>
                <span class="flex shrink-0 items-center gap-0.5 text-sm font-bold text-brand-700">
                    {{ __('store.app.add') }} @svg('heroicon-m-chevron-left', 'size-4 ltr:rotate-180')
                </span>
            </button>
            <button type="button" x-on:click="dismiss()" class="flex size-10 shrink-0 items-center justify-center rounded-full text-gray-400 hover:bg-gray-100"
                    aria-label="{{ __('store.app.close') }}">
                @svg('heroicon-m-x-mark', 'size-5')
            </button>
        </div>
    @endif

    {{-- راهنمای افزودن (وقتی مرورگر پنجره‌ی نصب نداد) --}}
    <template x-teleport="body">
        <div x-show="help" x-cloak class="fixed inset-0 z-[60] flex items-end justify-center bg-black/40 p-3 sm:items-center"
             x-on:click.self="help = false" x-on:keydown.escape.window="help = false" role="dialog" aria-modal="true"
             aria-labelledby="install-help-title">
            <div class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl">
                <div class="flex items-center gap-3">
                    <img src="{{ $store->iconUrl() }}" alt="" width="44" height="44" class="size-11 rounded-xl bg-brand-50 p-1.5">
                    <h2 id="install-help-title" class="flex-1 font-bold text-gray-900">{{ __('store.app.help_title') }}</h2>
                    <button type="button" x-on:click="help = false" class="flex size-10 items-center justify-center rounded-full text-gray-500 hover:bg-gray-100"
                            aria-label="{{ __('store.app.close') }}">
                        @svg('heroicon-m-x-mark', 'size-5')
                    </button>
                </div>
                <ol class="mt-4 list-decimal space-y-2 ps-5 text-sm leading-7 text-gray-700">
                    <li x-show="platform === 'ios'">{!! __('store.app.ios_1') !!}</li>
                    <li x-show="platform === 'ios'">{!! __('store.app.ios_2') !!}</li>
                    <li x-show="platform === 'ios'">{{ __('store.app.ios_3') }}</li>
                    <li x-show="platform === 'android'">{!! __('store.app.android_1') !!}</li>
                    <li x-show="platform === 'android'">{!! __('store.app.android_2') !!}</li>
                    <li x-show="platform === 'android'">{{ __('store.app.android_3') }}</li>
                    <li x-show="platform === 'desktop'">{{ __('store.app.desktop_1') }}</li>
                    <li x-show="platform === 'desktop'">{{ __('store.app.desktop_2') }}</li>
                </ol>
                <p class="mt-3 rounded-lg bg-gray-50 p-3 text-xs leading-6 text-gray-600">{{ __('store.app.help_note') }}</p>
                <button type="button" x-on:click="help = false" class="btn btn-primary mt-4 w-full">{{ __('store.app.ok') }}</button>
            </div>
        </div>
    </template>
</div>
