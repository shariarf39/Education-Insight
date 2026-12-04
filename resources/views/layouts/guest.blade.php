@php
    $hex = fn ($h) => implode(' ', sscanf($h ?: '#000000', '#%02x%02x%02x'));
    $logo = setting('logo') ? storage_url(setting('logo')) : asset('images/logo-header.png');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="base-url" content="{{ url('/') }}">
    <meta name="robots" content="noindex,follow">
    <title>{{ $title ?? t('অ্যাকাউন্ট', 'Account') }} | {{ site_name() }}</title>
    <link rel="icon" href="{{ setting('favicon') ? storage_url(setting('favicon')) : asset('images/favicon.png') }}">
    <meta name="theme-color" content="{{ setting('color_primary') }}">
    <script>
        (function () {
            var t = localStorage.getItem('theme');
            if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark');
        })();
    </script>
    <style>:root{--c-primary:{{ $hex(setting('color_primary')) }};--c-accent:{{ $hex(setting('color_accent')) }};--c-secondary:{{ $hex(setting('color_secondary')) }};--c-gold:{{ $hex(setting('color_gold', '#B8913A')) }};}</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-ink-50 dark:bg-slate-950">
<div class="grid min-h-screen lg:grid-cols-2">
    {{-- Brand panel --}}
    <aside class="relative hidden overflow-hidden lg:block">
        <img src="{{ asset('images/auth-bg.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-br from-brand-900/95 via-brand/90 to-teal/85"></div>
        <div class="relative flex h-full flex-col justify-between p-12 text-white">
            <a href="{{ lroute('home') }}" class="inline-block self-start rounded-2xl bg-white px-5 py-3 shadow-lg">
                <img src="{{ $logo }}" alt="{{ site_name() }}" class="h-16 w-auto">
            </a>
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.2em] text-gold-light">{{ setting('tagline_en') }}</p>
                <h2 class="mt-3 text-4xl font-bold leading-tight">{{ setting('tagline_bn') }}</h2>
                <ul class="mt-8 space-y-4 text-white/90">
                    @foreach ([
                        ['bookmark', t('পছন্দের খবর বুকমার্ক করে পরে পড়ুন', 'Bookmark stories to read later')],
                        ['bell', t('পছন্দের বিভাগ অনুসরণ করুন — ভর্তি, ফলাফল, চাকরি', 'Follow sections — admission, results, jobs')],
                        ['graduation', t('পরীক্ষা ও ফলাফলের আপডেট সবার আগে', 'Exam and result updates first')],
                    ] as [$icon, $text])
                        <li class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/15 ring-1 ring-gold/60"><x-ui-icon :name="$icon" class="h-5 w-5 text-gold-light"/></span>
                            {{ $text }}
                        </li>
                    @endforeach
                </ul>
            </div>
            <p class="text-xs text-white/60">© {{ bn(now()->year) }} {{ site_name() }} · {{ t('ছবি', 'Photo') }}: Wikimedia Commons (CC0)</p>
        </div>
    </aside>

    {{-- Form --}}
    <main class="flex flex-col items-center justify-center px-4 py-10 sm:px-8">
        <div class="mb-6 flex w-full max-w-md items-center justify-between">
            <a href="{{ lroute('home') }}" class="lg:hidden">
                <span class="inline-block rounded-xl dark:bg-white dark:px-2 dark:py-1"><img src="{{ $logo }}" alt="{{ site_name() }}" class="h-12 w-auto"></span>
            </a>
            <a href="{{ lroute('home') }}" class="ml-auto inline-flex min-h-[44px] items-center gap-1 text-sm font-medium text-ink-500 hover:text-brand dark:text-slate-400">
                <x-ui-icon name="chevron-left" class="h-4 w-4"/>{{ t('প্রচ্ছদে ফিরুন', 'Back to home') }}
            </a>
        </div>

        <div class="w-full max-w-md rounded-2xl border-t-4 border-gold bg-white p-6 shadow-xl ring-1 ring-ink-200/70 sm:p-8 dark:bg-slate-900 dark:ring-slate-800">
            {{ $slot }}
        </div>

        <p class="mt-6 max-w-md text-center text-xs text-ink-500">
            {{ t('প্রতিবেদক ও সম্পাদকরা', 'Reporters & editors:') }}
            <a href="{{ url(config('portal.admin_path')) }}" class="font-semibold text-brand underline-offset-2 hover:underline dark:text-gold">{{ t('অ্যাডমিন প্যানেলে লগইন করুন', 'sign in to the admin panel') }}</a>
        </p>
    </main>
</div>
</body>
</html>
