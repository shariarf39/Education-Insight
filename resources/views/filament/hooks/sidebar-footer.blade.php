<div class="ei-sidebar-footer" x-show="$store.sidebar.isOpen" x-cloak>
    <div style="font-weight:700;color:#fff">{{ __('Newsroom') }}</div>
    <div>{{ \App\Support\Bangla::localDate(now()) }}</div>
    <div>{{ \App\Support\Bangla::banglaCalendarDate(now()) }}</div>
    <div style="margin-top:.4rem;opacity:.6">Education Insight 24/7 · v1.0</div>
</div>
