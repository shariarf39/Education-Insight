<x-filament-widgets::widget>
    <x-filament::section :heading="__('System status')" icon="heroicon-o-server-stack">
        <div class="ei-health">
            <div>
                <div class="k">{{ __('Scheduler (cron)') }}</div>
                <div class="v" style="color: {{ $schedulerOk ? '#1B7A3A' : '#D7263D' }}">● {{ $schedulerOk ? __('Running') : __('Not running') }}</div>
                @if (! $schedulerOk)<div class="text-xs text-gray-500">php artisan schedule:work</div>@endif
            </div>
            <div>
                <div class="k">{{ __('Queue') }}</div>
                <div class="v">{{ \App\Support\Bangla::number($jobs) }} {{ __('jobs waiting') }}</div>
                @if ($failed)<div class="text-xs" style="color:#D7263D">{{ \App\Support\Bangla::number($failed) }} {{ __('failed') }}</div>@endif
            </div>
            <div>
                <div class="k">{{ __('Last backup') }}</div>
                <div class="v">{{ $lastBackup ? \App\Support\Bangla::ago($lastBackup) : __('None yet') }}</div>
            </div>
            <div>
                <div class="k">{{ __('Cache') }}</div>
                <div class="v">{{ $cache }}</div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
