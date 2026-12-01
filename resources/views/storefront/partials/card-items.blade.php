{{--
    فقط چند <li> با کارت جنس (پاسخ /products/cards برای علاقه‌مندی‌ها و بازدیدهای اخیر).
    جاوااسکریپت این را در یک <ul> می‌گذارد؛ Alpine کارت‌ها (قلب، نگاه سریع) را خودش راه می‌اندازد.
--}}
@foreach ($products as $product)
    <li class="{{ $itemClass ?? '' }}"><x-storefront.product-card :product="$product" /></li>
@endforeach
