<?php

namespace App\Enums;

enum PostStatus: string
{
    case Draft = 'draft';
    case Review = 'review';
    case Returned = 'returned';
    case Scheduled = 'scheduled';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'খসড়া',
            self::Review => 'পর্যালোচনায়',
            self::Returned => 'ফেরত',
            self::Scheduled => 'নির্ধারিত',
            self::Published => 'প্রকাশিত',
        };
    }
}
