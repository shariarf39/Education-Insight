<div class="ei-sidebar-footer" x-show="$store.sidebar.isOpen" x-cloak>
    <div style="font-weight:700;color:#fff">{{ __('Newsroom') }}</div>
    <div>{{ \App\Support\Bangla::localDate(now()) }}</div>
    <div>{{ \App\Support\Bangla::banglaCalendarDate(now()) }}</div>
    <a href="{{ url('/') }}" target="_blank" rel="noopener" class="ei-sidebar-site">
        <x-filament::icon icon="heroicon-m-globe-alt" class="h-4 w-4" /> {{ __('View website') }}
    </a>
    <div style="margin-top:.4rem;opacity:.6">Education Insight 24/7 · v1.0</div>
</div>
