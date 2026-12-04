@extends('layouts.public')

@section('content')
<div class="container max-w-xl py-24 text-center">
    <h1 class="text-3xl font-bold">{{ $title }}</h1>
    <p class="mt-3 text-ink-500">{{ $message }}</p>
    <a href="{{ lroute('home') }}" class="btn-primary mt-6">{{ t('প্রচ্ছদে ফিরুন', 'Back to home') }}</a>
</div>
@endsection
