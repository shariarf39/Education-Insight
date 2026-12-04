@php($colors = ['exam' => 'bg-brand text-white', 'admission' => 'bg-teal text-white', 'result' => 'bg-accent text-white', 'holiday' => 'bg-amber-500 text-white', 'other' => 'bg-ink-500 text-white'])
<li class="flex items-center gap-4">
    <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl {{ $colors[$event->event_type] ?? $colors['other'] }}">
        <span class="text-xl font-bold leading-none">{{ bn($event->starts_on->day) }}</span>
        <span class="text-[11px]">{{ is_bn() ? \App\Support\Bangla::MONTHS[$event->starts_on->month - 1] : $event->starts_on->format('M') }}</span>
    </div>
    <div class="min-w-0">
        <p class="font-semibold leading-snug">@if($event->link)<a href="{{ $event->link }}" class="headline-link">{{ $event->title }}</a>@else{{ $event->title }}@endif</p>
        <p class="text-xs text-ink-500">{{ \App\Models\CalendarEvent::TYPES[$event->event_type] ?? '' }}@if($event->ends_on && ! $event->ends_on->eq($event->starts_on)) · {{ t('চলবে', 'until') }} {{ local_date($event->ends_on) }}@endif</p>
    </div>
</li>
