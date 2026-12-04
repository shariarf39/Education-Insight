@props(['title', 'url' => null, 'tag' => 'h2'])
<div {{ $attributes->merge(['class' => 'mb-4 flex items-center justify-between border-b-2 border-ink-200 pb-2 dark:border-slate-800']) }}>
    <{{ $tag }} class="section-title">
        @if ($url)<a href="{{ $url }}" class="hover:text-brand">{{ $title }}</a>@else{{ $title }}@endif
    </{{ $tag }}>
    {{ $slot }}
    @if ($url)
        <a href="{{ $url }}" class="inline-flex min-h-[44px] items-center gap-1 text-sm font-medium text-brand hover:underline dark:text-sky-300">{{ t('আরও', 'More') }} <x-ui-icon name="chevron-right" class="h-4 w-4"/></a>
    @endif
</div>
