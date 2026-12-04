<li class="flex items-start gap-3 py-3">
    <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-accent/10 text-accent"><x-ui-icon name="file"/></span>
    <div class="min-w-0 flex-1">
        <a href="{{ $notice->url() }}" class="headline-link font-semibold leading-snug">{{ $notice->title }}</a>
        <p class="mt-0.5 text-xs text-ink-500">
            {{ \App\Models\Notice::TYPES[$notice->notice_type] ?? '' }}@if($notice->organisation) · {{ $notice->organisation }}@endif · {{ local_date($notice->notice_date) }}
        </p>
    </div>
    @if ($pdf = $notice->pdfUrl())
        <a href="{{ $pdf }}" target="_blank" rel="noopener" class="btn-ghost shrink-0 !px-3 text-accent" aria-label="{{ t('পিডিএফ ডাউনলোড', 'Download PDF') }}"><x-ui-icon name="download"/><span class="hidden sm:inline">PDF</span></a>
    @endif
</li>
