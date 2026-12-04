@props(['position', 'class' => ''])
@php($ad = app(\App\Services\AdService::class)->pick($position))
@if ($ad)
    @php($deviceClass = match ($ad->device) { 'desktop' => 'hidden md:flex', 'mobile' => 'flex md:hidden', default => 'flex' })
    <div class="ad-slot no-print {{ $deviceClass }} flex-col items-center justify-center {{ $class }}" data-ad-id="{{ $ad->id }}">
        <span class="mb-1 text-[10px] uppercase tracking-wider text-ink-500">{{ t('বিজ্ঞাপন', 'Advertisement') }}</span>
        @if ($ad->type === 'code')
            {!! $ad->code !!}
        @elseif ($ad->imageUrl())
            <a href="{{ $ad->url ? route('ads.click', $ad) : '#' }}" target="_blank" rel="sponsored noopener">
                <img src="{{ $ad->imageUrl() }}" alt="{{ $ad->title }}" loading="lazy" class="mx-auto h-auto max-w-full rounded">
            </a>
        @endif
    </div>
@endif
