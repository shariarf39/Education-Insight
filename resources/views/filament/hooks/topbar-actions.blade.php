@php
    $bn = app()->getLocale() === 'bn';
    $onWriter = request()->routeIs('filament.admin.resources.posts.create', 'filament.admin.resources.posts.edit');
@endphp
<div class="ei-topbar-actions me-2">
    @if (! $onWriter)
        @can('create_post')
            <a href="{{ \App\Filament\Resources\PostResource::getUrl('create') }}" class="ei-btn ei-btn-primary">
                <x-filament::icon icon="heroicon-m-pencil-square" />
                <span class="ei-hide-sm">{{ __('Write news') }}</span>
            </a>
        @endcan
    @endif
    <a href="{{ url('/') }}" target="_blank" rel="noopener" class="ei-btn ei-btn-ghost ei-btn-icon" title="{{ __('View website') }}" aria-label="{{ __('View website') }}">
        <x-filament::icon icon="heroicon-m-globe-alt" />
        <span>{{ __('View website') }}</span>
    </a>
    <div class="ei-lang" role="group" aria-label="Language">
        <a href="{{ route('admin.locale', 'bn') }}" @class(['on' => $bn])>বাং</a>
        <a href="{{ route('admin.locale', 'en') }}" @class(['on' => ! $bn])>EN</a>
    </div>
</div>
