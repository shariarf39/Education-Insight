@extends('layouts.public', ['seo' => \App\Support\Seo::make(['title' => t('পাতাটি পাওয়া যায়নি', 'Page not found'), 'noindex' => true])])

@section('content')
<div class="container max-w-2xl py-20 text-center">
    <p class="text-8xl font-bold text-brand/20">{{ bn(404) }}</p>
    <h1 class="mt-2 text-3xl font-bold">{{ t('দুঃখিত, পাতাটি খুঁজে পাওয়া যায়নি', 'Sorry, this page could not be found') }}</h1>
    <p class="mt-3 text-ink-500">{{ t('লিংকটি ভুল হতে পারে অথবা খবরটি সরিয়ে নেওয়া হয়েছে। নিচে খুঁজে দেখুন।', 'The link may be wrong or the story was removed. Try searching below.') }}</p>
    <form action="{{ lroute('search') }}" class="mx-auto mt-6 flex max-w-md gap-2">
        <label for="nf-q" class="sr-only">Search</label>
        <input id="nf-q" name="q" type="search" class="input min-h-[44px]" placeholder="{{ t('খবর খুঁজুন…', 'Search news…') }}">
        <button class="btn-primary"><x-ui-icon name="search"/></button>
    </form>
    <a href="{{ lroute('home') }}" class="btn-ghost mt-4">{{ t('প্রচ্ছদে ফিরুন', 'Back to home') }}</a>
</div>
@endsection
