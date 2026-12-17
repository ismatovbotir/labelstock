<?php

use App\Support\Locales;

if (! function_exists('lroute')) {
    /** route() for storefront pages, in the current language (/ru/..., /en/..., Uzbek without prefix). */
    function lroute(string $name, mixed $parameters = [], ?string $locale = null, bool $absolute = true): string
    {
        return Locales::route($name, $parameters, $locale, $absolute);
    }
}
