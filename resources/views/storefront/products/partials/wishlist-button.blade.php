{{--
    دکمه‌ی قلب «علاقه‌مندی‌ها» در صفحه‌ی جنس و «نگاه سریع» (فقط با جاوااسکریپت؛ در همین دستگاه ذخیره می‌شود).
    ورودی: $productId، $name
--}}
<button type="button" x-data x-cloak @click="$store.wishlist.toggle({{ (int) $productId }})"
        :aria-pressed="$store.wishlist.has({{ (int) $productId }}) ? 'true' : 'false'"
        :aria-label="$store.wishlist.has({{ (int) $productId }}) ? @js(__('store.card.wishlist_remove', ['name' => $name])) : @js(__('store.card.wishlist_add', ['name' => $name]))"
        :class="$store.wishlist.has({{ (int) $productId }}) ? 'border-red-200 bg-red-50 text-red-600' : 'border-gray-200 bg-white text-gray-600 hover:text-red-600'"
        class="inline-flex size-11 shrink-0 items-center justify-center rounded-full border transition-colors">
    <span x-show="! $store.wishlist.has({{ (int) $productId }})">@svg('heroicon-o-heart', 'size-6')</span>
    <span x-show="$store.wishlist.has({{ (int) $productId }})">@svg('heroicon-s-heart', 'size-6')</span>
</button>
