@php($colors = ['created' => '#1B7A3A', 'updated' => '#1C78C8', 'deleted' => '#D7263D'])
<x-filament-widgets::widget>
    <x-filament::section :heading="__('Recent activity')" icon="heroicon-o-clock">
        <ul class="ei-list">
            @forelse ($items as $item)
                <li>
                    <span class="ei-dot" style="background: {{ $colors[$item['event']] ?? '#64748B' }}"></span>
                    <div style="flex:1;min-width:0">
                        <div class="text-sm"><strong>{{ $item['who'] }}</strong>
                            <span class="ei-chip" style="background:#F1F5F9;color:#475569">{{ __($item['event']) }} · {{ __(\Illuminate\Support\Str::lower(\Illuminate\Support\Str::headline($item['what']))) }}</span>
                        </div>
                        <div class="text-sm text-gray-600 dark:text-gray-400" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $item['name'] }}</div>
                    </div>
                    <span class="text-xs text-gray-500" style="white-space:nowrap">{{ \App\Support\Bangla::ago($item['when']) }}</span>
                </li>
            @empty
                <li class="text-sm text-gray-500">{{ __('No activity yet.') }}</li>
            @endforelse
        </ul>
    </x-filament::section>
</x-filament-widgets::widget>
