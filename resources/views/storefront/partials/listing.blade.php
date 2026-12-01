{{--
    لیست اجناس با فیلتر و مرتب‌سازی (مشترک بین صفحه‌ی دسته و جستجو). بی جاوااسکریپت هم کار می‌کند
    (فیلتر یک فورم GET است)؛ Alpine فقط دکمه‌ی «فیلتر» را در موبایل باز و بسته می‌کند.
    ۱۰ قوس ۱۴۰۵ (الگو: علی‌بابا): بازه‌های قیمت آماده از قیمت‌های واقعی همین مجموعه، «فقط تخفیف‌دار»،
    گزینه‌ها به شکل چیپ (رنگ با دایره‌ی رنگ)، چیپ فیلترهای روشن با ×، شبکه‌ی پرتراکم‌تر در کمپیوتر.

    ورودی: $products (صفحه‌بندی‌شده)، $facets، $filters، $showRelevance (در جستجو «مرتبط‌ترین»)
--}}
@php
    $showRelevance = $showRelevance ?? false;
    $sorts = collect($showRelevance ? ['relevance'] : [])->merge(\App\Services\Catalog\ListingFilters::SORTS)->all();
    $defaultSort = $showRelevance ? 'relevance' : 'new';
    $clearUrl = url()->current().($filters->query !== '' ? '?'.http_build_query(['q' => $filters->query]) : '');
    $count = \App\Support\Num::toFa((string) $products->total());
    $baseQuery = request()->query();
    $chips = \App\Services\Catalog\ListingChips::active($filters, $facets, url()->current(), $baseQuery);
    $presets = \App\Services\Catalog\ListingChips::pricePresets($facets['min'], $facets['max']);
    $presetUrl = function (array $preset) use ($baseQuery): string {
        $q = $baseQuery;
        unset($q['page'], $q['min'], $q['max']);
        if ($preset['min'] !== null) { $q['min'] = $preset['min']; }
        if ($preset['max'] !== null) { $q['max'] = $preset['max']; }

        return url()->current().'?'.http_build_query($q);
    };
    $swatch = fn (?string $hex): ?string => $hex && preg_match('/^#[0-9a-f]{6}$/i', $hex) ? $hex : null;
    $chipClass = 'inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-full border border-gray-300 bg-white px-3 text-sm text-gray-700 transition-colors hover:border-brand-600 peer-checked:border-brand-700 peer-checked:bg-brand-50 peer-checked:font-bold peer-checked:text-brand-800 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-600';
@endphp

<div class="mt-6 md:grid md:grid-cols-[15rem_1fr] md:items-start md:gap-6" x-data="{ open: false }">
    {{-- فیلتر --}}
    <aside>
        <button type="button" class="btn btn-outline w-full md:hidden" @click="open = ! open" :aria-expanded="open">
            @svg('heroicon-o-adjustments-horizontal', 'size-5')
            {{ __('store.listing.filters') }}
            @if ($filters->activeCount() > 0)
                <span class="rounded-full bg-brand-700 px-2 text-xs text-white">{{ \App\Support\Num::toFa((string) $filters->activeCount()) }}</span>
            @endif
        </button>

        <form method="get" action="{{ url()->current() }}" :class="open ? '' : 'max-md:hidden'"
              class="card mt-3 space-y-5 p-4 md:mt-0" aria-label="{{ __('store.listing.filters') }}">
            @if ($filters->query !== '')
                <input type="hidden" name="q" value="{{ $filters->query }}">
            @endif
            @if ($filters->sort !== $defaultSort)
                <input type="hidden" name="sort" value="{{ $filters->sort }}">
            @endif

            {{-- قیمت --}}
            <fieldset>
                <legend class="mb-2 text-sm font-bold text-gray-900">{{ __('store.listing.price') }}</legend>
                <div class="flex items-center gap-2">
                    <input type="text" name="min" inputmode="decimal" dir="ltr" value="{{ $filters->minPrice !== null ? (int) $filters->minPrice : '' }}"
                           placeholder="{{ $facets['min'] !== null ? (int) $facets['min'] : __('store.listing.price_from') }}"
                           aria-label="{{ __('store.listing.price_from') }}" class="form-input min-w-0 text-center">
                    <span class="text-gray-400" aria-hidden="true">—</span>
                    <input type="text" name="max" inputmode="decimal" dir="ltr" value="{{ $filters->maxPrice !== null ? (int) $filters->maxPrice : '' }}"
                           placeholder="{{ $facets['max'] !== null ? (int) $facets['max'] : __('store.listing.price_to') }}"
                           aria-label="{{ __('store.listing.price_to') }}" class="form-input min-w-0 text-center">
                </div>
                <p class="form-help">{{ __('store.listing.price_help') }}</p>
                @if ($presets !== [])
                    <p class="mt-2 mb-1 text-xs text-gray-500">{{ __('store.listing.price_presets') }}</p>
                    <ul class="flex flex-wrap gap-1.5">
                        @foreach ($presets as $preset)
                            @php
                                $on = (string) ($preset['min'] ?? '') === (string) ($filters->minPrice !== null ? (int) $filters->minPrice : '')
                                    && (string) ($preset['max'] ?? '') === (string) ($filters->maxPrice !== null ? (int) $filters->maxPrice : '');
                            @endphp
                            <li>
                                <a href="{{ $presetUrl($preset) }}" @if ($on) aria-current="true" @endif
                                   class="inline-flex min-h-9 items-center rounded-full border px-3 text-xs {{ $on ? 'border-brand-700 bg-brand-50 font-bold text-brand-800' : 'border-gray-300 bg-white text-gray-700 hover:border-brand-600' }}">{{ $preset['label'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </fieldset>

            <div>
                <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm text-gray-800">
                    <input type="checkbox" name="in_stock" value="1" class="form-check" @checked($filters->inStock)>
                    {{ __('store.listing.in_stock_only') }}
                </label>
                <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm text-gray-800">
                    <input type="checkbox" name="on_sale" value="1" class="form-check" @checked($filters->onSale)>
                    {{ __('store.listing.on_sale_only') }}
                </label>
            </div>

            {{-- برند --}}
            @if ($facets['brands']->isNotEmpty())
                <fieldset>
                    <legend class="mb-1 text-sm font-bold text-gray-900">{{ __('store.listing.brand') }}</legend>
                    <div class="flex max-h-56 flex-wrap gap-1.5 overflow-y-auto p-0.5">
                        @foreach ($facets['brands'] as $brand)
                            <label class="relative">
                                <input type="checkbox" name="brand[]" value="{{ $brand->id }}" class="peer sr-only" @checked(in_array($brand->id, $filters->brandIds, true))>
                                <span class="{{ $chipClass }}" dir="auto">{{ $brand->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif

            {{-- مشخصه‌های فیلترپذیر دسته (سایز، رنگ، حافظه…) --}}
            @foreach ($facets['attributes'] as $facet)
                <fieldset>
                    <legend class="mb-1 text-sm font-bold text-gray-900">{{ $facet['attribute']->tr('name') }}</legend>
                    <div class="flex max-h-56 flex-wrap gap-1.5 overflow-y-auto p-0.5">
                        @foreach ($facet['options'] as $option)
                            <label class="relative">
                                <input type="checkbox" name="f[{{ $facet['attribute']->id }}][]" value="{{ $option->id }}" class="peer sr-only"
                                       @checked(in_array($option->id, $filters->options[$facet['attribute']->id] ?? [], true))>
                                <span class="{{ $chipClass }}">
                                    @if ($swatch($option->color_hex))
                                        <span class="size-4 shrink-0 rounded-full border border-gray-300" style="background: {{ $swatch($option->color_hex) }}" aria-hidden="true"></span>
                                    @endif
                                    {{ $option->tr('value') }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary flex-1">{{ __('store.listing.apply') }}</button>
                @if ($filters->activeCount() > 0)
                    <a href="{{ $clearUrl }}" class="btn btn-outline">{{ __('store.listing.clear') }}</a>
                @endif
            </div>
        </form>
    </aside>

    {{-- نتیجه --}}
    <section class="mt-5 min-w-0 md:mt-0" aria-label="{{ __('store.listing.results') }}">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
            <p class="text-sm text-gray-600">{{ __('store.listing.count', ['count' => $count]) }}</p>
            <nav class="-mx-1 flex gap-1 overflow-x-auto px-1 md:ms-auto" aria-label="{{ __('store.listing.sort') }}">
                @foreach ($sorts as $key)
                    @php $active = $filters->sort === $key; @endphp
                    <a href="{{ request()->fullUrlWithQuery(['sort' => $key === $defaultSort ? null : $key, 'page' => null]) }}"
                       @if ($active) aria-current="true" @endif
                       class="inline-flex min-h-11 shrink-0 items-center rounded-full border px-4 text-sm {{ $active ? 'border-brand-700 bg-brand-50 font-bold text-brand-800' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}">
                        {{ __('store.listing.sorts.'.$key) }}
                    </a>
                @endforeach
            </nav>
        </div>

        {{-- فیلترهای روشن: هر کدام با × جدا برداشته می‌شود --}}
        @if ($chips !== [])
            <div class="mt-3 flex flex-wrap items-center gap-2" aria-label="{{ __('store.listing.active_filters') }}">
                @foreach ($chips as $chip)
                    <a href="{{ $chip['url'] }}" aria-label="{{ __('store.listing.remove_filter', ['label' => $chip['label']]) }}"
                       class="inline-flex min-h-9 items-center gap-1 rounded-full bg-brand-50 ps-3 pe-2 text-xs font-medium text-brand-800 ring-1 ring-brand-200 hover:bg-brand-100">
                        <span dir="auto">{{ $chip['label'] }}</span> @svg('heroicon-m-x-mark', 'size-4')
                    </a>
                @endforeach
                <a href="{{ $clearUrl }}" class="inline-flex min-h-9 items-center px-2 text-xs text-gray-500 underline-offset-2 hover:text-red-700 hover:underline">{{ __('store.listing.clear') }}</a>
            </div>
        @endif

        @if ($products->isEmpty())
            <div class="card mt-4 p-8 text-center">
                @svg('heroicon-o-magnifying-glass', 'mx-auto size-12 text-gray-300')
                <h2 class="mt-3 font-bold text-gray-900">{{ __('store.listing.empty_heading') }}</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-7 text-gray-500">{{ __('store.listing.empty_text') }}</p>
                @if ($filters->activeCount() > 0)
                    <a href="{{ $clearUrl }}" class="btn btn-outline mt-4">{{ __('store.listing.clear') }}</a>
                @endif
            </div>
        @else
            <ul class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3 xl:grid-cols-4">
                @foreach ($products as $product)
                    <li><x-storefront.product-card :product="$product" /></li>
                @endforeach
            </ul>
            {{ $products->links() }}
        @endif
    </section>
</div>
