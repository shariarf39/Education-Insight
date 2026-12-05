<?php

namespace App\Filament\Resources\PostResource\Pages\Concerns;

use Filament\Actions\Action;

/**
 * Shared writing tools for the create/edit story screens:
 * - Save button in the page header (always visible, no bulky bottom bar)
 * - "Focus mode": full-screen, distraction-free writing with its own slim bar
 * - Ctrl/⌘ + S to save
 */
trait WriterTools
{
    protected function focusModeAction(): Action
    {
        return Action::make('focusMode')
            ->label(__('Focus mode'))
            ->icon('heroicon-o-arrows-pointing-out')
            ->color('gray')
            ->iconButton()
            ->size('lg')
            ->tooltip(__('Focus mode: full-screen writing'))
            ->alpineClickHandler("window.eiFocus && window.eiFocus(true)");
    }

    /** Primary save button shown in the header. $method is "create" or "save". */
    protected function headerSaveAction(string $method, string $label): Action
    {
        return Action::make('headerSave')
            ->label($label)
            ->icon('heroicon-m-check')
            ->color('primary')
            ->keyBindings(['mod+s'])
            ->action(fn () => $this->{$method}());
    }
}
