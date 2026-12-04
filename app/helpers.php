<?php

use App\Services\SettingService;
use App\Support\Bangla;
use Illuminate\Support\Facades\Storage;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingService::class)->get($key, $default);
    }
}

if (! function_exists('is_bn')) {
    function is_bn(): bool
    {
        return app()->getLocale() === 'bn';
    }
}

if (! function_exists('bn')) {
    /** Bangla digits when the active locale is Bangla. */
    function bn(string|int|float|null $value): string
    {
        return Bangla::number($value);
    }
}

if (! function_exists('tr_field')) {
    /** Pick the localised attribute of a model (e.g. title_bn / title_en). */
    function tr_field(?object $model, string $field): ?string
    {
        if (! $model) {
            return null;
        }
        if (! is_bn() && filled($model->{$field.'_en'} ?? null)) {
            return $model->{$field.'_en'};
        }

        return $model->{$field.'_bn'} ?? null;
    }
}

if (! function_exists('site_name')) {
    function site_name(): string
    {
        return is_bn() ? setting('site_name_bn') : setting('site_name_en');
    }
}

if (! function_exists('lroute')) {
    /** Localised route: prefixes "en." on the English site. */
    function lroute(string $name, mixed $params = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $prefixed = $locale === 'en' ? 'en.'.$name : $name;

        return route(Illuminate\Support\Facades\Route::has($prefixed) ? $prefixed : $name, $params);
    }
}

if (! function_exists('site_url')) {
    /** Turns a root-relative path ("/results") into a full URL that respects sub-folder installs. */
    function site_url(?string $path): ?string
    {
        if ($path === null || $path === '' || $path === '#') {
            return $path;
        }

        return str_starts_with($path, '/') && ! str_starts_with($path, '//') ? url($path) : $path;
    }
}

if (! function_exists('storage_url')) {
    function storage_url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }
}

if (! function_exists('local_date')) {
    function local_date($date, bool $withTime = false): string
    {
        return Bangla::localDate($date, null, $withTime);
    }
}

if (! function_exists('ago')) {
    function ago($date): string
    {
        return Bangla::ago($date);
    }
}

if (! function_exists('t')) {
    /** Tiny UI dictionary for bilingual strings. */
    function t(string $bn, ?string $en = null): string
    {
        return is_bn() || $en === null ? $bn : $en;
    }
}
