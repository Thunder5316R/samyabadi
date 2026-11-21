<?php

use App\Support\Bn;

if (! function_exists('t')) {
    /** Admin labels in the signed-in user's language (Bangla by default). */
    function t(string $bn, string $en): string
    {
        return app()->getLocale() === 'en' ? $en : $bn;
    }
}
if (! function_exists('bn')) {
    function bn($v): string { return Bn::digits($v); }
}
