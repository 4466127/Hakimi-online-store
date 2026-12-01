{{--
    افزودن به سبد (همان فورم و همان آدرس cart.add؛ منطق سبد و تسویه دست نخورده)، واتساپ و تماس.
    باید داخل x-data="productPicker(...)" باشد. ورودی: $current، $qtyId، $whatsapp (لینک اول)، $store
--}}
@php $qtyId = $qtyId ?? 'add-qty'; @endphp
<div class="mt-4 flex flex-col gap-2 sm:flex-row">
    @if ($current && Route::has('cart.add'))
        <form method="post" action="{{ route('cart.add') }}" class="flex flex-1 gap-2">
            @csrf
            <input type="hidden" name="variant_id" value="{{ $current['id'] }}" :value="current ? current.id : ''">
            <label class="sr-only" for="{{ $qtyId }}">{{ __('cart.add_qty') }}</label>
            <select id="{{ $qtyId }}" name="qty" class="form-input w-20 shrink-0 px-2" aria-label="{{ __('cart.add_qty') }}">
                @for ($n = 1; $n <= 10; $n++)
                    <option value="{{ $n }}">{{ \App\Support\Num::toFa((string) $n) }}</option>
                @endfor
            </select>
            <button type="submit" class="btn btn-primary flex-1" :disabled="! current || ! current.available" @disabled(! $current['available'])>
                @svg('heroicon-o-shopping-cart', 'size-5') {{ __('cart.add') }}
            </button>
        </form>
    @elseif (! Route::has('cart.add'))
        <button type="button" class="btn btn-primary flex-1" disabled aria-disabled="true" title="{{ __('store.header.soon') }}">
            @svg('heroicon-o-shopping-cart', 'size-5') {{ __('store.product.add_to_cart') }} ({{ __('store.header.soon') }})
        </button>
    @endif
    @if ($whatsapp)
        <a :href="whatsappHref()" href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-whatsapp flex-1">
            @svg('heroicon-o-chat-bubble-left-right', 'size-5') {{ __('store.product.order_whatsapp') }}
        </a>
    @endif
    @if ($store->telLink())
        <a href="{{ $store->telLink() }}" class="btn btn-outline" aria-label="{{ __('store.header.call') }}">
            @svg('heroicon-o-phone', 'size-5') <span class="sm:hidden">{{ __('store.header.call') }}</span>
        </a>
    @endif
</div>
