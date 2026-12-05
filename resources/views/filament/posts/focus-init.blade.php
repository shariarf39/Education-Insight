@php($saveMethod = $this instanceof \App\Filament\Resources\PostResource\Pages\EditPost ? 'save' : 'create')
{{-- Focus mode: full-screen, distraction-free writing. Remembered between visits; Esc exits. --}}
<script>
    window.eiFocus = function (on) {
        on = on === true;
        document.body.classList.toggle('ei-focus', on);
        localStorage.setItem('eiFocus', on ? '1' : '0');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };
</script>
<div
    x-data
    x-init="if (localStorage.getItem('eiFocus') === '1' || new URLSearchParams(location.search).get('focus') === '1') { document.body.classList.add('ei-focus') }"
    x-on:keydown.escape.window="if (document.body.classList.contains('ei-focus')) { window.eiFocus(false) }"
    class="ei-focus-bar"
>
    <div class="ei-focus-bar-inner">
        <div class="ei-focus-brand">
            <img src="{{ asset('images/logo-emblem.png') }}" alt="" class="ei-focus-logo">
            <span>{{ __('Focus mode') }}</span>
            <span class="ei-focus-sep">·</span>
            <span class="ei-focus-title" x-text="($wire.data?.title_bn || '{{ __('New story') }}').slice(0, 70)"></span>
        </div>
        <div class="ei-focus-actions">
            <button type="button" class="ei-focus-btn ei-focus-save" wire:click="{{ $saveMethod }}" wire:loading.attr="disabled" wire:target="{{ $saveMethod }}">
                <x-filament::loading-indicator class="h-4 w-4" wire:loading wire:target="{{ $saveMethod }}" />
                <x-filament::icon icon="heroicon-m-check" class="h-4 w-4" wire:loading.remove wire:target="{{ $saveMethod }}" />
                <span class="ei-focus-label">{{ $saveMethod === 'save' ? __('Save changes') : __('Save story') }}</span>
            </button>
            <button type="button" class="ei-focus-btn" x-on:click="window.eiFocus(false)" title="{{ __('Exit focus') }} (Esc)" aria-label="{{ __('Exit focus') }}">
                <x-filament::icon icon="heroicon-m-arrows-pointing-in" class="h-4 w-4" />
                <span class="ei-focus-label">{{ __('Exit focus') }}</span>
            </button>
        </div>
    </div>
</div>
