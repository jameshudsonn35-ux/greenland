<?php

use App\Services\Settings\SettingsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

if (! function_exists('setting')) {
    /**
     * Get a typed setting value, using the seeded default_value when available.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        $value = app(SettingsService::class)->get($key);

        if ($value !== null) {
            return $value;
        }

        return func_num_args() > 1 ? $default : config("settings.{$key}");
    }
}

if (! function_exists('setting_public')) {
    /**
     * Get a public setting that is safe to use in views sent to unauthenticated users.
     */
    function setting_public(string $key, mixed $default = null): mixed
    {
        return app(SettingsService::class)->public($key, $default);
    }
}

if (! function_exists('setting_bool')) {
    function setting_bool(string $key, bool $default = false): bool
    {
        $fallback = func_num_args() > 1
            ? $default
            : (filter_var(config("settings.{$key}", false), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false);

        return app(SettingsService::class)->boolean($key, $fallback);
    }
}

if (! function_exists('saferoute')) {
    /**
     * Return a route URL when the named route exists, otherwise fall back to '#'.
     *
     * @param  mixed  $parameters  Model, array, or scalar passed through to route().
     */
    function saferoute(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        if (! Route::has($name)) {
            return '#';
        }

        if (! is_array($parameters) && ! ($parameters instanceof Model)) {
            $parameters = $parameters === null ? [] : [$parameters];
        }

        return route($name, $parameters, $absolute);
    }
}
