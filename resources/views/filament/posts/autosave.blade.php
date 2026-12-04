<div wire:poll.30s="autosave" class="flex items-center gap-2 text-xs text-gray-500">
    <x-filament::icon icon="heroicon-m-cloud-arrow-up" class="h-4 w-4" />
    @if ($this->lastAutosave)
        {{ __('Draft autosaved at') }} {{ $this->lastAutosave }} — {{ __('stored as a revision; click Save to apply.') }}
    @else
        {{ __('Autosave is on: a draft revision is stored every 30 seconds while you edit.') }}
    @endif
</div>
