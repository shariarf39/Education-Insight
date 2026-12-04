@php
    /** @var \App\Support\Seo $seo */
    $seo ??= \App\Support\Seo::make();
    $locale = app()->getLocale();
    $hex = fn ($h) => implode(' ', sscanf($h ?: '#000000', '#%02x%02x%02x'));
    $logo = setting('logo') ? storage_url(setting('logo')) : asset('images/logo-header.png');
    $logoDark = setting('logo_dark') ? storage_url(setting('logo_dark')) : $logo;
    $altUrlBn = $seo->alternates['bn'] ?? route('home');
    $altUrlEn = $seo->alternates['en'] ?? route('en.home');
    $socials = collect(['facebook', 'youtube', 'twitter', 'linkedin', 'instagram', 'telegram'])
        ->mapWithKeys(fn ($s) => [$s => setting('social_'.$s)])->filter();
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="base-url" content="{{ url('/') }}">
    <title>{{ $seo->fullTitle() }}</title>
    <meta name="description" content="{{ $seo->metaDescription() }}">
    @if ($seo->keywords)<meta name="keywords" content="{{ $seo->keywords }}">@endif
    <meta name="robots" content="{{ $seo->noindex ? 'noindex,follow' : 'index,follow,max-image-preview:large' }}">
    <link rel="canonical" href="{{ $seo->canonicalUrl() }}">
    @foreach ($seo->alternates as $lang => $href)
        <link rel="alternate" hreflang="{{ $lang === 'bn' ? 'bn-BD' : 'en' }}" href="{{ $href }}">
    @endforeach
    @if (isset($seo->alternates['bn']))<link rel="alternate" hreflang="x-default" href="{{ $seo->alternates['bn'] }}">@endif

    {{-- Open Graph / Twitter --}}
    <meta property="og:site_name" content="{{ site_name() }}">
    <meta property="og:type" content="{{ $seo->type }}">
    <meta property="og:title" content="{{ $seo->title ?: site_name() }}">
    <meta property="og:description" content="{{ $seo->metaDescription() }}">
    <meta property="og:url" content="{{ $seo->canonicalUrl() }}">
    <meta property="og:image" content="{{ $seo->imageUrl() }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:locale" content="{{ $locale === 'bn' ? 'bn_BD' : 'en_US' }}">
    @foreach (array_filter($seo->extraMeta) as $prop => $content)<meta property="{{ $prop }}" content="{{ $content }}">@endforeach
    @if (setting('facebook_app_id'))<meta property="fb:app_id" content="{{ setting('facebook_app_id') }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seo->title ?: site_name() }}">
    <meta name="twitter:description" content="{{ $seo->metaDescription() }}">
    <meta name="twitter:image" content="{{ $seo->imageUrl() }}">

    <link rel="icon" href="{{ setting('favicon') ? storage_url(setting('favicon')) : asset('images/favicon.png') }}">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <meta name="theme-color" content="{{ setting('color_primary') }}">
    <link rel="alternate" type="application/rss+xml" title="{{ site_name() }}" href="{{ route('feed') }}">

    {{-- Theme: respect saved choice, else system preference (runs before paint to avoid flashing) --}}
    <script>
        (function () {
            var t = localStorage.getItem('theme');
            if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark');
        })();
    </script>
    <style>:root{--c-primary:{{ $hex(setting('color_primary')) }};--c-accent:{{ $hex(setting('color_accent')) }};--c-secondary:{{ $hex(setting('color_secondary')) }};--c-gold:{{ $hex(setting('color_gold', '#B8913A')) }};}</style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @foreach ($seo->jsonLd as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endforeach

    @if (setting('gtm_id'))
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ setting('gtm_id') }}');</script>
    @elseif (setting('google_analytics_id'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ setting('google_analytics_id') }}"></script>
        <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{{ setting('google_analytics_id') }}');</script>
    @endif
    @if (setting('adsense_publisher_id'))
        <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ setting('adsense_publisher_id') }}" crossorigin="anonymous"></script>
    @endif
    @if (config('services.onesignal.app_id'))
        <script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
        <script>window.OneSignalDeferred=window.OneSignalDeferred||[];OneSignalDeferred.push(async function(OneSignal){await OneSignal.init({appId:"{{ config('services.onesignal.app_id') }}"});});</script>
    @endif
    @stack('head')
</head>
<body class="min-h-screen pb-[env(safe-area-inset-bottom)]">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded focus:bg-white focus:px-4 focus:py-2 focus:text-brand">{{ t('মূল বিষয়বস্তুতে যান', 'Skip to content') }}</a>

<div x-data="siteHeader" @keydown.escape.window="searchOpen = false; mobileOpen = false">
    {{-- ======= Top bar ======= --}}
    <div class="hidden border-b-2 border-gold bg-brand-900 text-[13px] text-white/90 md:block dark:bg-black">
        <div class="container flex h-10 items-center justify-between gap-4">
            <div class="flex items-center gap-4 overflow-hidden whitespace-nowrap">
                <span class="flex items-center gap-1.5"><x-ui-icon name="calendar" class="h-4 w-4 opacity-70"/>{{ $dates['en'] }}</span>
                <span class="hidden opacity-80 lg:inline">|</span>
                <span class="hidden lg:inline">{{ $dates['bangla'] }}</span>
                <span class="hidden opacity-80 lg:inline">|</span>
                <span class="hidden lg:inline">{{ $dates['hijri'] }}</span>
                <span class="hidden items-center gap-1.5 xl:flex" x-data="clock"><x-ui-icon name="clock" class="h-4 w-4 opacity-70"/><span x-text="time"></span></span>
            </div>
            <div class="flex items-center gap-1">
                @foreach ($socials as $network => $url)
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="inline-flex h-8 w-8 items-center justify-center rounded-full hover:bg-white/10" aria-label="{{ ucfirst($network) }}">
                        <x-ui-icon :name="$network === 'twitter' ? 'x-social' : $network" class="h-4 w-4"/>
                    </a>
                @endforeach
                @if (setting('epaper_enabled') === '1')
                    <a href="{{ lroute('epaper') }}" class="ml-2 rounded px-2 py-1 hover:bg-white/10">{{ t('ই-পেপার', 'E-paper') }}</a>
                @endif
                <a href="{{ $locale === 'bn' ? $altUrlEn : $altUrlBn }}" hreflang="{{ $locale === 'bn' ? 'en' : 'bn' }}" class="ml-1 rounded border border-white/30 px-2 py-0.5 font-en hover:bg-white/10">{{ $locale === 'bn' ? 'English' : 'বাংলা' }}</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="ml-1 rounded px-2 py-1 hover:bg-white/10">{{ t('অ্যাকাউন্ট', 'Account') }}</a>
                @else
                    <a href="{{ route('login') }}" class="ml-1 rounded px-2 py-1 hover:bg-white/10">{{ t('লগইন', 'Login') }}</a>
                @endauth
            </div>
        </div>
    </div>

    {{-- ======= Logo + leaderboard ======= --}}
    <div class="border-b border-ink-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="container flex items-center justify-between gap-6 py-4">
            <a href="{{ lroute('home') }}" class="shrink-0" aria-label="{{ site_name() }}">
                <span class="inline-block rounded-xl dark:bg-white dark:px-3 dark:py-1.5">
                    <img src="{{ $logo }}" alt="{{ site_name() }}" class="h-14 w-auto md:h-[72px]" width="340" height="88">
                </span>
                <span class="mt-1 hidden text-xs font-medium text-gold sm:block">{{ is_bn() ? setting('tagline_bn') : setting('tagline_en') }}</span>
            </a>
            <x-ad position="header_leaderboard" class="hidden max-w-[728px] flex-1 md:flex"/>
        </div>
        <x-ad position="header_mobile" class="px-4 pb-3 md:hidden"/>
    </div>

    {{-- ======= Main navigation (sticky, compacts on scroll) ======= --}}
    <nav class="sticky top-0 z-40 border-b border-ink-200 bg-white/95 shadow-sm backdrop-blur dark:border-slate-800 dark:bg-slate-900/95" aria-label="{{ t('প্রধান মেনু', 'Main menu') }}">
        <div class="container flex items-center gap-2" :class="compact ? 'h-12' : 'h-14'">
            <button class="icon-btn lg:hidden" @click="mobileOpen = true" aria-label="{{ t('মেনু', 'Menu') }}"><x-ui-icon name="menu"/></button>
            <a href="{{ lroute('home') }}" class="icon-btn hidden text-brand lg:inline-flex" aria-label="{{ t('প্রচ্ছদ', 'Home') }}"><x-ui-icon name="home"/></a>
            <a href="{{ lroute('home') }}" x-show="compact" x-cloak class="font-bold text-brand lg:hidden">{{ site_name() }}</a>

            <ul class="hidden flex-1 items-center lg:flex">
                @foreach ($headerMenu as $item)
                    @php($hasChildren = $item->children->isNotEmpty() || ($item->mega && $item->category?->children->isNotEmpty()))
                    <li class="group/nav relative" @if($item->mega) style="position:static" @endif>
                        <a href="{{ $item->link() }}" @if($item->new_tab) target="_blank" rel="noopener" @endif
                           class="flex h-14 items-center gap-1 px-3 text-[15px] font-semibold text-ink-700 transition hover:text-brand dark:text-slate-200 dark:hover:text-sky-300"
                           :class="compact ? '!h-12' : ''">
                            {{ $item->title }} @if($hasChildren)<x-ui-icon name="chevron-down" class="h-3.5 w-3.5 opacity-60"/>@endif
                        </a>
                        @if ($item->mega && $item->category)
                            <div class="invisible absolute inset-x-0 top-full z-50 border-t-2 border-brand bg-white opacity-0 shadow-xl transition group-hover/nav:visible group-hover/nav:opacity-100 group-focus-within/nav:visible group-focus-within/nav:opacity-100 dark:bg-slate-900">
                                <div class="container grid grid-cols-12 gap-6 py-6">
                                    <div class="col-span-4 grid grid-cols-2 gap-3 content-start">
                                        @foreach ($item->category->children->take(8) as $child)
                                            <a href="{{ $child->url() }}" class="flex items-center gap-2 rounded-lg p-2 hover:bg-ink-50 dark:hover:bg-slate-800">
                                                @if ($child->thumbUrl())<img src="{{ $child->thumbUrl() }}" alt="" class="h-10 w-14 rounded object-cover" loading="lazy">@else<span class="h-10 w-1 rounded" style="background: {{ $child->color ?: 'rgb(var(--c-primary))' }}"></span>@endif
                                                <span class="text-sm font-semibold">{{ $child->name }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                    <div class="col-span-8 grid grid-cols-3 gap-4">
                                        @foreach ($megaPosts[$item->id] ?? [] as $mp)
                                            <x-post-card :post="$mp" heading-tag="p"/>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @elseif ($item->children->isNotEmpty())
                            <ul class="invisible absolute left-0 top-full z-50 min-w-[220px] rounded-b-lg border-t-2 border-brand bg-white py-2 opacity-0 shadow-xl transition group-hover/nav:visible group-hover/nav:opacity-100 group-focus-within/nav:visible group-focus-within/nav:opacity-100 dark:bg-slate-900">
                                @foreach ($item->children as $child)
                                    <li class="group/sub relative">
                                        <a href="{{ $child->link() }}" class="flex items-center justify-between px-4 py-2.5 text-sm hover:bg-ink-50 hover:text-brand dark:hover:bg-slate-800">
                                            {{ $child->title }} @if($child->children->isNotEmpty())<x-ui-icon name="chevron-right" class="h-3.5 w-3.5"/>@endif
                                        </a>
                                        @if ($child->children->isNotEmpty())
                                            <ul class="invisible absolute left-full top-0 min-w-[200px] rounded-lg bg-white py-2 opacity-0 shadow-xl transition group-hover/sub:visible group-hover/sub:opacity-100 dark:bg-slate-900">
                                                @foreach ($child->children as $grand)
                                                    <li><a href="{{ $grand->link() }}" class="block px-4 py-2.5 text-sm hover:bg-ink-50 hover:text-brand dark:hover:bg-slate-800">{{ $grand->title }}</a></li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>

            <div class="ml-auto flex items-center">
                <button class="icon-btn" @click="searchOpen = true; $nextTick(() => $refs.searchInput.focus())" aria-label="{{ t('অনুসন্ধান', 'Search') }}"><x-ui-icon name="search"/></button>
                <button class="icon-btn" @click="$store.theme.toggle()" :aria-label="$store.theme.dark ? 'Light mode' : 'Dark mode'">
                    <x-ui-icon name="moon" x-show="!$store.theme.dark"/><x-ui-icon name="sun" x-show="$store.theme.dark" x-cloak/>
                </button>
                <a href="{{ $locale === 'bn' ? $altUrlEn : $altUrlBn }}" class="icon-btn font-en text-xs font-bold md:hidden" aria-label="Switch language">{{ $locale === 'bn' ? 'EN' : 'বা' }}</a>
            </div>
        </div>

        {{-- Breaking news ticker --}}
        @if ($breaking->isNotEmpty())
            <div class="flex h-10 items-stretch overflow-hidden border-t border-accent/20 bg-white dark:bg-slate-900" role="region" aria-label="{{ t('ব্রেকিং নিউজ', 'Breaking news') }}">
                <span class="z-10 flex shrink-0 items-center gap-1.5 bg-accent px-3 text-sm font-bold text-white md:px-5"><x-ui-icon name="bolt" class="h-4 w-4 animate-pulse"/>{{ t('ব্রেকিং', 'Breaking') }}</span>
                <div class="group relative flex-1 overflow-hidden">
                    <div class="flex w-max animate-ticker items-center group-hover:[animation-play-state:paused] group-focus-within:[animation-play-state:paused]" style="--ticker-duration: {{ max(25, $breaking->count() * 12) }}s">
                        @foreach ([1, 2] as $loopCopy)
                            @foreach ($breaking as $b)
                                <a href="{{ $b['url'] ?: '#' }}" class="flex h-10 items-center whitespace-nowrap px-5 text-sm font-medium text-ink hover:text-accent dark:text-slate-100" @if($loopCopy === 2) tabindex="-1" aria-hidden="true" @endif>
                                    <span class="mr-3 inline-block h-2 w-2 rounded-full bg-accent"></span>{{ $b['title'] }}
                                </a>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </nav>

    {{-- ======= Mobile off-canvas menu ======= --}}
    <div x-show="mobileOpen" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-black/50" @click="mobileOpen = false" x-transition.opacity></div>
        <aside class="absolute inset-y-0 left-0 flex w-80 max-w-[85vw] flex-col overflow-y-auto bg-white shadow-xl dark:bg-slate-900"
               x-show="mobileOpen" x-transition:enter="transition duration-200" x-transition:enter-start="-translate-x-full" x-transition:leave="transition duration-150" x-transition:leave-end="-translate-x-full">
            <div class="flex items-center justify-between border-b p-4 dark:border-slate-800">
                <span class="rounded-lg dark:bg-white dark:px-2 dark:py-1"><img src="{{ $logo }}" alt="{{ site_name() }}" class="h-10 w-auto"></span>
                <button class="icon-btn" @click="mobileOpen = false" aria-label="Close"><x-ui-icon name="x"/></button>
            </div>
            <div class="space-y-1 border-b p-4 text-xs text-ink-500 dark:border-slate-800">
                <p>{{ $dates['en'] }}</p><p>{{ $dates['bangla'] }}</p><p>{{ $dates['hijri'] }}</p>
            </div>
            <ul class="flex-1 p-2">
                @foreach (($mobileMenu->isNotEmpty() ? $mobileMenu : $headerMenu) as $item)
                    <li x-data="{ open: false }">
                        <div class="flex items-center">
                            <a href="{{ $item->link() }}" class="flex min-h-[44px] flex-1 items-center rounded-lg px-3 font-semibold hover:bg-ink-50 dark:hover:bg-slate-800">{{ $item->title }}</a>
                            @if ($item->children->isNotEmpty())
                                <button class="icon-btn" @click="open = !open" :aria-expanded="open" aria-label="Expand"><x-ui-icon name="chevron-down" class="h-4 w-4 transition" ::class="open && 'rotate-180'"/></button>
                            @endif
                        </div>
                        @if ($item->children->isNotEmpty())
                            <ul x-show="open" x-cloak class="ml-4 border-l pl-2 dark:border-slate-700">
                                @foreach ($item->children as $child)
                                    <li><a href="{{ $child->link() }}" class="flex min-h-[44px] items-center rounded-lg px-3 text-sm hover:bg-ink-50 dark:hover:bg-slate-800">{{ $child->title }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="flex flex-wrap gap-2 border-t p-4 dark:border-slate-800">
                @auth<a href="{{ route('dashboard') }}" class="btn-primary flex-1">{{ t('অ্যাকাউন্ট', 'Account') }}</a>@else<a href="{{ route('login') }}" class="btn-primary flex-1">{{ t('লগইন', 'Login') }}</a>@endauth
                @if (setting('epaper_enabled') === '1')<a href="{{ lroute('epaper') }}" class="btn-ghost flex-1 ring-1 ring-ink-200">{{ t('ই-পেপার', 'E-paper') }}</a>@endif
            </div>
        </aside>
    </div>

    {{-- ======= Full-screen search overlay ======= --}}
    <div x-show="searchOpen" x-cloak x-transition.opacity class="fixed inset-0 z-50 bg-ink/95 backdrop-blur dark:bg-black/95" role="dialog" aria-modal="true" aria-label="{{ t('অনুসন্ধান', 'Search') }}">
        <div class="container max-w-3xl pt-16 md:pt-24" x-data="searchOverlay('{{ route('search.suggest') }}')" @click.outside="searchOpen = false">
            <button class="icon-btn absolute right-4 top-4 text-white hover:bg-white/10" @click="searchOpen = false" aria-label="Close"><x-ui-icon name="x" class="h-7 w-7"/></button>
            <form action="{{ lroute('search') }}" method="get" role="search">
                <label for="site-search" class="sr-only">{{ t('খুঁজুন', 'Search') }}</label>
                <div class="flex items-center border-b-2 border-white/40 focus-within:border-white">
                    <x-ui-icon name="search" class="h-7 w-7 text-white/60"/>
                    <input id="site-search" x-ref="searchInput" x-model="q" @input="fetch()" name="q" type="search" autocomplete="off"
                           placeholder="{{ t('খবর খুঁজুন…', 'Search news…') }}" class="w-full border-0 bg-transparent px-4 py-4 text-2xl text-white placeholder-white/50 focus:ring-0 md:text-3xl">
                </div>
            </form>
            <div class="mt-6 space-y-1">
                <template x-if="loading"><div class="space-y-3"><div class="skeleton h-14 opacity-20"></div><div class="skeleton h-14 opacity-20"></div></div></template>
                <template x-for="r in results" :key="r.url">
                    <a :href="r.url" class="flex items-center gap-4 rounded-lg p-2 text-white hover:bg-white/10">
                        <img :src="r.image" alt="" class="h-14 w-24 rounded object-cover">
                        <span><span class="block font-semibold" x-text="r.title"></span><span class="text-xs text-white/60" x-text="(r.category ? r.category + ' · ' : '') + r.date"></span></span>
                    </a>
                </template>
                <template x-if="q.length >= 2 && !loading && results.length === 0"><p class="text-white/60">{{ t('কোনো ফলাফল পাওয়া যায়নি। এন্টার চেপে বিস্তারিত খুঁজুন।', 'No suggestions. Press Enter to search.') }}</p></template>
            </div>
        </div>
    </div>
</div>

<main id="main" class="min-h-[60vh]">
    @yield('content')
</main>

{{-- ======= Footer ======= --}}
<footer class="mt-12 border-t-4 border-gold bg-brand-900 text-white/80 dark:bg-black">
    <div class="container grid gap-10 py-12 md:grid-cols-2 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <span class="inline-block rounded-xl bg-white px-3 py-2"><img src="{{ $logoDark }}" alt="{{ site_name() }}" class="h-14 w-auto" loading="lazy"></span>
            <p class="mt-4 text-sm leading-relaxed">{{ is_bn() ? setting('about_bn') : setting('about_en') }}</p>
            <div class="mt-5 flex flex-wrap gap-2">
                @foreach ($socials as $network => $url)
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="inline-flex h-11 w-11 items-center justify-center rounded-full bg-white/10 hover:bg-white/20" aria-label="{{ ucfirst($network) }}"><x-ui-icon :name="$network === 'twitter' ? 'x-social' : $network" class="h-5 w-5"/></a>
                @endforeach
            </div>
        </div>
        @foreach ($footerMenu->take(2) as $column)
            <div class="lg:col-span-2">
                <h2 class="mb-4 font-bold text-white">{{ $column->title }}</h2>
                <ul class="space-y-1 text-sm">
                    @foreach ($column->children as $link)
                        <li><a href="{{ $link->link() }}" class="inline-flex min-h-[32px] items-center hover:text-white hover:underline">{{ $link->title }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endforeach
        <div class="lg:col-span-4">
            <h2 class="mb-4 font-bold text-white">{{ t('যোগাযোগ', 'Contact') }}</h2>
            <ul class="space-y-2 text-sm">
                <li>{{ setting('editor_name') }}</li>
                <li>{{ setting('publisher_name') }}</li>
                <li class="flex gap-2"><x-ui-icon name="map-pin" class="h-4 w-4 shrink-0 translate-y-0.5"/>{{ setting('address') }}</li>
                <li class="flex gap-2"><x-ui-icon name="phone" class="h-4 w-4 shrink-0 translate-y-0.5"/><a href="tel:{{ preg_replace('/[^+\d]/', '', setting('phone')) }}">{{ bn(setting('phone')) }}</a></li>
                <li class="flex gap-2"><x-ui-icon name="mail" class="h-4 w-4 shrink-0 translate-y-0.5"/><a href="mailto:{{ setting('email') }}" class="font-en">{{ setting('email') }}</a></li>
            </ul>
            @if (setting('app_android') || setting('app_ios'))
                <div class="mt-4 flex gap-2">
                    @if (setting('app_android'))<a href="{{ setting('app_android') }}" class="rounded-lg bg-white/10 px-3 py-2 text-xs hover:bg-white/20">Google Play</a>@endif
                    @if (setting('app_ios'))<a href="{{ setting('app_ios') }}" class="rounded-lg bg-white/10 px-3 py-2 text-xs hover:bg-white/20">App Store</a>@endif
                </div>
            @endif
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="container flex flex-col gap-3 py-5 text-xs md:flex-row md:items-center md:justify-between">
            <p>© {{ bn(now()->year) }} {{ site_name() }}। {{ t('সর্বস্বত্ব সংরক্ষিত।', 'All rights reserved.') }}</p>
            <ul class="flex flex-wrap gap-x-4 gap-y-1">
                @foreach ($footerPages as $page)
                    <li><a href="{{ $page->url() }}" class="hover:text-white hover:underline">{{ $page->title }}</a></li>
                @endforeach
                <li><a href="{{ lroute('archive') }}" class="hover:text-white hover:underline">{{ t('আর্কাইভ', 'Archive') }}</a></li>
                <li><a href="{{ route('feed') }}" class="hover:text-white hover:underline">RSS</a></li>
            </ul>
        </div>
    </div>
</footer>

{{-- Sticky mobile ad (bottom-safe) --}}
<div x-data="{ show: true }" x-show="show" class="fixed inset-x-0 bottom-0 z-30 bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-2px_10px_rgba(0,0,0,.1)] md:hidden dark:bg-slate-900/95">
    @php($sticky = app(\App\Services\AdService::class)->pick('sticky_mobile'))
    @if ($sticky)
        <button @click="show = false" class="absolute -top-7 right-2 rounded-t bg-white px-2 text-xs dark:bg-slate-900" aria-label="Close ad">✕</button>
        <x-ad position="sticky_mobile" class="py-1"/>
    @else
        <span x-init="show = false"></span>
    @endif
</div>

@stack('scripts')
</body>
</html>
