{{--
    «پیام‌ها» (۸ قوس ۱۴۰۵، الگوی زنگوله‌ی دیجی‌کالا): خبر سفارش، پرداخت، فروش من و پیام بازارک.
    خوانده‌نشده با نقطه‌ی آبی و متن پررنگ. زدن روی عنوان، پیام را خوانده می‌کند و صفحه‌ی مربوط را باز می‌کند.
--}}
@extends('storefront.layouts.app')

@section('title', __('notifications.title'))
@push('head')<meta name="robots" content="noindex">@endpush

@php
    use App\Support\Jalali;
    use App\Support\Num;

    $icons = [
        'order' => 'heroicon-o-shopping-bag',
        'payment' => 'heroicon-o-banknotes',
        'seller' => 'heroicon-o-building-storefront',
        'announcement' => 'heroicon-o-megaphone',
    ];
    $filters = $isSeller ? ['all', 'unread', 'orders', 'seller'] : ['all', 'unread', 'orders'];
@endphp

@section('content')
    <div class="container-page py-6 md:py-10">
        <div class="mx-auto max-w-3xl">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-xl font-bold text-gray-900">{{ __('notifications.title') }}</h1>
                <a href="{{ route('account') }}" class="text-sm font-medium text-brand-700 hover:underline">{{ __('customer.account.title') }}</a>
            </div>

            <x-storefront.flash />

            <p class="form-help mb-4">{{ __('notifications.help') }}</p>

            {{-- فیلترها --}}
            <nav class="mb-4 flex gap-2 overflow-x-auto pb-1" aria-label="{{ __('notifications.title') }}">
                @foreach ($filters as $key)
                    <a href="{{ route('account.notifications', $key === 'all' ? [] : ['filter' => $key]) }}"
                       @if ($filter === $key) aria-current="page" @endif
                       class="inline-flex min-h-10 shrink-0 items-center gap-1.5 rounded-full border px-4 text-sm {{ $filter === $key ? 'border-brand-600 bg-brand-50 font-bold text-brand-800' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50' }}">
                        {{ __('notifications.filters.'.$key) }}
                        @if ($key === 'unread' && $unreadCount > 0)
                            <span class="rounded-full bg-red-600 px-1.5 text-xs font-bold text-white">{{ Num::toFa((string) $unreadCount) }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            @if ($notifications->total() > 0)
                <div class="mb-3 flex flex-wrap justify-end gap-2">
                    @if ($unreadCount > 0)
                        <form method="post" action="{{ route('account.notifications.read-all') }}">
                            @csrf
                            <button type="submit" class="btn btn-outline min-h-10 text-sm">
                                @svg('heroicon-o-check', 'size-5') {{ __('notifications.mark_all_read') }}
                            </button>
                        </form>
                    @endif
                    @if ($filter === 'all')
                        <form method="post" action="{{ route('account.notifications.clear') }}"
                              x-data x-on:submit="if (! confirm(@js(__('notifications.confirm_clear')))) $event.preventDefault()">
                            @csrf
                            @method('delete')
                            <button type="submit" class="btn min-h-10 px-3 text-sm text-red-700 hover:bg-red-50">
                                @svg('heroicon-o-trash', 'size-5') {{ __('notifications.clear_all') }}
                            </button>
                        </form>
                    @endif
                </div>
            @endif

            @if ($notifications->isEmpty())
                <div class="card flex flex-col items-center gap-3 p-8 text-center">
                    @svg('heroicon-o-bell', 'size-10 text-gray-300')
                    <p class="text-gray-700">{{ $filter === 'all' ? __('notifications.empty') : __('notifications.empty_filtered') }}</p>
                </div>
            @else
                <ul class="space-y-2">
                    @foreach ($notifications as $notification)
                        @php
                            $data = $notification->data;
                            $kind = in_array($data['kind'] ?? '', array_keys($icons), true) ? $data['kind'] : 'order';
                            $unread = $notification->read_at === null;
                        @endphp
                        <li class="card flex items-start gap-3 p-4 {{ $unread ? 'ring-1 ring-brand-200' : '' }}" data-notification>
                            <span class="relative flex size-10 shrink-0 items-center justify-center rounded-full {{ $unread ? 'bg-brand-50 text-brand-700' : 'bg-gray-100 text-gray-500' }}">
                                @svg($icons[$kind], 'size-5')
                                @if ($unread)
                                    <span class="absolute -top-0.5 -end-0.5 size-3 rounded-full bg-sky-500 ring-2 ring-white" aria-hidden="true"></span>
                                @endif
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs text-gray-500">
                                    {{ __('notifications.kinds.'.$kind) }} · {{ Jalali::dateTime($notification->created_at) }}
                                    @if ($unread)<span class="sr-only">({{ __('notifications.unread') }})</span>@endif
                                </p>
                                <a href="{{ route('account.notifications.open', ['id' => $notification->id]) }}"
                                   class="mt-0.5 block text-sm leading-6 {{ $unread ? 'font-bold text-gray-900' : 'font-medium text-gray-700' }} hover:text-brand-700">
                                    {{ $data['title'] ?? '' }}
                                </a>
                                <p class="mt-1 text-sm leading-6 text-gray-600">{{ $data['body'] ?? '' }}</p>

                                <div class="mt-2 flex flex-wrap items-center gap-1">
                                    @if (! empty($data['url']))
                                        <a href="{{ route('account.notifications.open', ['id' => $notification->id]) }}"
                                           class="inline-flex min-h-10 items-center gap-1 rounded-lg px-2 text-sm font-medium text-sky-700 hover:bg-sky-50">
                                            {{ __('notifications.open') }} @svg('heroicon-m-chevron-left', 'size-4 ltr:rotate-180')
                                        </a>
                                    @endif
                                    @if ($unread)
                                        <form method="post" action="{{ route('account.notifications.read', ['id' => $notification->id]) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex min-h-10 items-center gap-1 rounded-lg px-2 text-sm text-gray-600 hover:bg-gray-100">
                                                @svg('heroicon-o-check', 'size-4') {{ __('notifications.mark_read') }}
                                            </button>
                                        </form>
                                    @endif
                                    <form method="post" action="{{ route('account.notifications.destroy', ['id' => $notification->id]) }}" class="ms-auto">
                                        @csrf
                                        @method('delete')
                                        <button type="submit" class="inline-flex min-h-10 items-center gap-1 rounded-lg px-2 text-sm text-red-700 hover:bg-red-50"
                                                aria-label="{{ __('notifications.delete') }}: {{ $data['title'] ?? '' }}">
                                            @svg('heroicon-o-trash', 'size-4') {{ __('notifications.delete') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-6">{{ $notifications->links() }}</div>
            @endif
        </div>
    </div>
@endsection
