<?php

namespace App\Support;

use Mews\Purifier\Facades\Purifier;

/** Server-side allowlist for article HTML. Never trust the editor's browser. */
class Html
{
    public static function clean(?string $html): string
    {
        return trim((string) Purifier::clean((string) $html, 'article'));
    }
}
