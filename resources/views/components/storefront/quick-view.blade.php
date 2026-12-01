{{--
    پنجره‌ی «نگاه سریع» (یک بار در قالب صفحه). کارت جنس رویداد bz-quick-view را می‌فرستد؛ این پنجره
    /quick/{slug} را می‌گیرد و نشان می‌دهد. <dialog> مرورگر: Esc می‌بندد، فوکوس داخل پنجره می‌ماند.
    مرورگری که dialog ندارد یا اگر گرفتن نشد: صفحه‌ی کامل جنس باز می‌شود.
--}}
<dialog x-data="quickView" x-ref="dialog" @bz-quick-view.window="open($event.detail)" @close="reset()" @click="backdrop($event)"
        aria-labelledby="quick-view-title" aria-label="{{ __('store.quick.title') }}"
        class="m-auto max-h-[92dvh] w-[min(56rem,calc(100%-1.5rem))] overflow-visible rounded-2xl bg-transparent p-0 backdrop:bg-navy-900/55 backdrop:backdrop-blur-[2px] max-md:mb-0 max-md:w-full max-md:max-w-none max-md:rounded-b-none">
    <div class="relative max-h-[92dvh] overflow-y-auto overscroll-contain rounded-2xl bg-white p-4 shadow-2xl md:p-6 max-md:rounded-b-none max-md:pb-[calc(1rem+env(safe-area-inset-bottom))]">
        {{-- دکمه‌ی بستن: چسپیده بالای پنجره هنگام اسکرول، بی گرفتن جای محتوا --}}
        <div class="sticky top-0 z-30 h-0">
            <button type="button" @click="close()" aria-label="{{ __('store.quick.close') }}"
                    class="absolute -end-1 -top-1 flex size-11 items-center justify-center rounded-full bg-white/95 text-gray-600 shadow ring-1 ring-black/5 hover:text-gray-900">
                @svg('heroicon-o-x-mark', 'size-6')
            </button>
        </div>

        <div x-show="loading" class="flex min-h-72 flex-col items-center justify-center gap-3 text-sm text-gray-500" role="status">
            <span class="size-9 animate-spin rounded-full border-4 border-brand-100 border-t-brand-600 motion-reduce:animate-none" aria-hidden="true"></span>
            {{ __('store.quick.loading') }}
        </div>

        <div x-show="failed" x-cloak class="flex min-h-60 flex-col items-center justify-center gap-3 text-center text-sm text-gray-600" role="alert">
            @svg('heroicon-o-exclamation-triangle', 'size-10 text-accent-600')
            <p>{{ __('store.quick.error') }}</p>
            <a :href="page" class="btn btn-primary">{{ __('store.quick.full_page') }}</a>
        </div>

        <div x-ref="body"></div>
    </div>
</dialog>
