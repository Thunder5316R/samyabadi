<?php

namespace App\Enums;

enum Role: string
{
    case Reporter = 'reporter';
    case Editor = 'editor';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Reporter => 'প্রতিবেদক',
            self::Editor => 'সম্পাদক',
            self::Admin => 'অ্যাডমিন',
        };
    }
}
