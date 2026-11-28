{{--
    آیکون ساده‌ی شبکه‌های اجتماعی (SVG خطی درون صفحه؛ بی فایل و بی CDN). رنگ از currentColor.
    name: instagram | facebook | telegram | tiktok | youtube
--}}
@props(['name'])
<svg {{ $attributes->merge(['class' => 'size-6']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('instagram')
            <rect x="3.5" y="3.5" width="17" height="17" rx="5" />
            <circle cx="12" cy="12" r="4" />
            <circle cx="17.2" cy="6.8" r="0.6" fill="currentColor" stroke="none" />
            @break
        @case('facebook')
            <circle cx="12" cy="12" r="8.5" />
            <path d="M13.2 20.4V13h2.3l.4-2.7h-2.7V8.8c0-.8.3-1.3 1.4-1.3H16V5.2a14 14 0 0 0-2-.1c-2 0-3.4 1.2-3.4 3.4v1.8H8.4V13h2.2v7.4" />
            @break
        @case('telegram')
            <path d="M20.5 4.2 3.3 10.9c-.8.3-.8 1.4 0 1.6l4.3 1.4 1.7 5.1c.2.6 1 .8 1.4.3l2.4-2.5 4.2 3.1c.6.4 1.4.1 1.5-.6l2.9-14c.2-.8-.6-1.4-1.2-1.1Z" />
            <path d="m7.6 13.9 9.2-6.1-6.6 7.5" />
            @break
        @case('tiktok')
            <path d="M14 3.5v11.3a3.8 3.8 0 1 1-3.8-3.8" />
            <path d="M14 3.5c.4 2.6 2.3 4.4 5 4.6" />
            @break
        @case('youtube')
            <rect x="2.8" y="5.5" width="18.4" height="13" rx="4" />
            <path d="m10.3 9.3 4.6 2.7-4.6 2.7Z" fill="currentColor" />
            @break
    @endswitch
</svg>
