@php($bn = app()->getLocale() === 'bn')
<div class="ei-topbar-actions me-2">
    @can('create_post')
        <a href="{{ \App\Filament\Resources\PostResource::getUrl('create') }}" class="ei-btn ei-btn-primary">
            <x-filament::icon icon="heroicon-m-pencil-square" />
            <span class="ei-hide-sm">{{ __('Write news') }}</span>
        </a>
    @endcan
    <a href="{{ url('/') }}" target="_blank" rel="noopener" class="ei-btn ei-btn-ghost ei-hide-sm" title="{{ __('View website') }}">
        <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" />
        {{ __('View website') }}
    </a>
    <div class="ei-lang" role="group" aria-label="Language">
        <a href="{{ route('admin.locale', 'bn') }}" @class(['on' => $bn])>বাং</a>
        <a href="{{ route('admin.locale', 'en') }}" @class(['on' => ! $bn])>EN</a>
    </div>
</div>
