<?php

namespace App\Filament\Concerns;

/**
 * Passes navigation labels, groups, model labels and titles through the
 * translator so the admin panel follows the English / বাংলা switch.
 * Works for Resources and Pages (only the methods that exist are used).
 */
trait TranslatesLabels
{
    public static function getNavigationLabel(): string
    {
        return __(parent::getNavigationLabel());
    }

    public static function getNavigationGroup(): ?string
    {
        $group = parent::getNavigationGroup();

        return $group ? __($group) : null;
    }

    public static function getModelLabel(): string
    {
        return __(parent::getModelLabel());
    }

    public static function getPluralModelLabel(): string
    {
        return __(parent::getPluralModelLabel());
    }
}
