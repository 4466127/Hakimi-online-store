{{--
    پیام کوتاه پایین صفحه (مثلاً «به علاقه‌مندی‌ها اضافه شد — دیدن»). رویداد bz-toast: {text, link?, linkText?}.
    بالای نوار پایین موبایل؛ صفحه‌خوان آن را می‌خواند (aria-live).
--}}
<div x-data="toast" @bz-toast.window="show($event.detail)" aria-live="polite" role="status"
     data-bz-text="{{ json_encode([
         'wishlistAdded' => __('store.wishlist.added'),
         'wishlistRemoved' => __('store.wishlist.removed'),
         'wishlistView' => __('store.wishlist.view'),
         'wishlistUrl' => route('wishlist'),
     ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
     class="pointer-events-none fixed inset-x-0 bottom-[calc(5.5rem+env(safe-area-inset-bottom))] z-50 flex justify-center px-4 md:bottom-6">
    <div x-show="open" x-cloak x-transition.opacity.duration.200ms
         class="pointer-events-auto flex max-w-md items-center gap-3 rounded-xl bg-navy-900 px-4 py-2.5 text-sm text-white shadow-lg">
        <span x-text="text"></span>
        <a x-show="link" :href="link" class="font-bold text-accent-400 underline-offset-2 hover:underline" x-text="linkText"></a>
    </div>
</div>
