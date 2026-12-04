@extends('layouts.public')

@php($pages = $epaper?->getMedia('pages') ?? collect())

@section('content')
<div class="container mt-8" x-data="{ page: 0, total: {{ $pages->count() }}, zoom: false }">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-3xl font-bold">{{ t('ই-পেপার', 'E-paper') }}</h1>
            @if ($epaper)<p class="text-ink-500">{{ local_date($epaper->date) }}</p>@endif
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <label for="ep-date" class="sr-only">Date</label>
            <select id="ep-date" class="input min-h-[44px] w-auto" onchange="window.location = '{{ rtrim(lroute('epaper'), '/') }}/' + this.value">
                @foreach ($dates as $d)<option value="{{ $d->toDateString() }}" @selected($epaper && $epaper->date->eq($d))>{{ local_date($d) }}</option>@endforeach
            </select>
            @if ($epaper && ($pdf = $epaper->getFirstMediaUrl('pdf')))
                <a href="{{ $pdf }}" class="btn-primary" target="_blank" rel="noopener"><x-ui-icon name="download"/>PDF</a>
            @endif
        </div>
    </div>

    @if ($pages->isEmpty())
        <p class="py-24 text-center text-ink-500">{{ t('এই তারিখের ই-পেপার পাওয়া যায়নি।', 'No e-paper available for this date.') }}</p>
    @else
        <div class="mt-6 grid gap-6 lg:grid-cols-12">
            <div class="order-2 flex gap-3 overflow-x-auto lg:order-1 lg:col-span-2 lg:max-h-[80vh] lg:flex-col lg:overflow-y-auto">
                @foreach ($pages as $i => $p)
                    <button @click="page = {{ $i }}" class="shrink-0 overflow-hidden rounded-lg ring-2" :class="page === {{ $i }} ? 'ring-brand' : 'ring-transparent'" aria-label="Page {{ $i + 1 }}">
                        <img src="{{ $p->getUrl('thumb') ?: $p->getUrl() }}" alt="" class="w-24 lg:w-full" loading="lazy">
                        <span class="block bg-ink-50 py-1 text-xs dark:bg-slate-800">{{ t('পৃষ্ঠা', 'Page') }} {{ bn($i + 1) }}</span>
                    </button>
                @endforeach
            </div>
            <div class="order-1 lg:order-2 lg:col-span-10">
                <div class="mb-3 flex items-center justify-between">
                    <button class="btn-ghost ring-1 ring-ink-200" @click="page = Math.max(0, page - 1)" :disabled="page === 0"><x-ui-icon name="chevron-left"/>{{ t('আগের', 'Prev') }}</button>
                    <span class="text-sm">{{ t('পৃষ্ঠা', 'Page') }} <span x-text="page + 1"></span> / {{ $pages->count() }}</span>
                    <button class="btn-ghost ring-1 ring-ink-200" @click="page = Math.min(total - 1, page + 1)" :disabled="page === total - 1">{{ t('পরের', 'Next') }}<x-ui-icon name="chevron-right"/></button>
                </div>
                <div class="overflow-auto rounded-xl bg-white p-2 ring-1 ring-ink-200 dark:bg-slate-900" :class="zoom ? 'cursor-zoom-out' : 'cursor-zoom-in'" @click="zoom = !zoom">
                    @foreach ($pages as $i => $p)
                        <img x-show="page === {{ $i }}" @if($i) x-cloak loading="lazy" @endif src="{{ $p->getUrl() }}" alt="{{ t('পৃষ্ঠা', 'Page') }} {{ $i + 1 }}" class="mx-auto transition-all" :class="zoom ? 'max-w-none w-[180%]' : 'w-full'">
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
