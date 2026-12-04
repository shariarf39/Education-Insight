@php($colors = ['job' => '#D7263D', 'exam' => '#0E2A5C', 'admission' => '#1B7A3A', 'result' => '#B8913A', 'holiday' => '#F59E0B', 'other' => '#64748B'])
<x-filament-widgets::widget>
    <x-filament::section :heading="__('Upcoming deadlines & events')" icon="heroicon-o-calendar-days">
        <ul class="ei-list">
            @forelse ($items as $item)
                @php($days = (int) today()->diffInDays($item['date'], false))
                <li>
                    <span class="ei-dot" style="background: {{ $colors[$item['type']] ?? '#64748B' }}"></span>
                    <div style="flex:1;min-width:0">
                        <a href="{{ $item['url'] }}" class="font-semibold hover:underline" style="display:block">{{ $item['title'] }}</a>
                        <span class="text-xs text-gray-500">{{ \App\Support\Bangla::localDate($item['date']) }}</span>
                    </div>
                    <span class="ei-chip" style="background: {{ $days <= 3 ? '#FDE8EB' : '#E8F3EC' }}; color: {{ $days <= 3 ? '#B91C1C' : '#1B7A3A' }}">
                        {{ $days === 0 ? __('today') : \App\Support\Bangla::number($days).' '.__('days left') }}
                    </span>
                </li>
            @empty
                <li class="text-sm text-gray-500">{{ __('No upcoming deadlines.') }}</li>
            @endforelse
        </ul>
    </x-filament::section>
</x-filament-widgets::widget>
