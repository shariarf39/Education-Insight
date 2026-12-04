<x-filament-widgets::widget>
    <div class="ei-welcome">
        <div style="position:relative;z-index:1">
            <h2>{{ $greeting }}, {{ $name }} 👋</h2>
            <p style="opacity:.85;margin-top:.15rem">{{ __('Here is what is happening in the newsroom today.') }}</p>
            <p class="dates">{{ implode('  •  ', $dates) }}</p>
        </div>
        @if ($actions->isNotEmpty())
            <div class="ei-quick">
                @foreach ($actions as $a)
                    <a href="{{ $a['url'] }}"><x-filament::icon :icon="$a['icon']" />{{ $a['label'] }}</a>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
