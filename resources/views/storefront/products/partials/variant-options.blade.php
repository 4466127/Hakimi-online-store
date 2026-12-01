{{--
    انتخاب نوع (سایز/رنگ…) با Alpine. باید داخل x-data="productPicker(...)" باشد.
    ورودی: $groups (ProductPage::groups)
--}}
@php
    $swatch = fn (?string $hex): ?string => $hex && preg_match('/^#[0-9a-f]{6}$/i', $hex) ? $hex : null;
@endphp
@foreach ($groups as $group)
    <div class="mt-5">
        <p class="mb-2 text-sm font-medium text-gray-800">
            {{ $group['name'] }}:
            <span class="font-bold text-gray-900" x-text="selectedLabel({{ $group['id'] }})"></span>
        </p>
        <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="{{ $group['name'] }}">
            @foreach ($group['options'] as $option)
                <button type="button" role="radio"
                        :aria-checked="selected[{{ $group['id'] }}] === {{ $option['id'] }}"
                        @click="pick({{ $group['id'] }}, {{ $option['id'] }})"
                        :class="optionClass({{ $group['id'] }}, {{ $option['id'] }})"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-xl border px-3 text-sm transition-colors">
                    @if ($swatch($option['hex']))
                        <span class="size-5 rounded-full border border-gray-300" style="background: {{ $swatch($option['hex']) }}" aria-hidden="true"></span>
                    @endif
                    {{ $option['value'] }}
                </button>
            @endforeach
        </div>
    </div>
@endforeach
