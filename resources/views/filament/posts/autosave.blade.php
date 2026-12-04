<div wire:poll.30s="autosave" class="text-xs text-gray-500">
    @if ($this->lastAutosave)
        Draft autosaved at {{ $this->lastAutosave }} (stored as a revision; click Save to apply).
    @else
        Autosave is on: a draft revision is stored every 30 seconds while you edit.
    @endif
</div>
