<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Re-encodes every uploaded image with GD. This drops EXIF/GPS data and any payload hidden in the file,
 * caps the size, and stores under a random name on the media disk (local now, Cloudflare R2 in production).
 */
class ImageStore
{
    public const MAX_WIDTH = 1600;

    public static function store(UploadedFile $file, string $dir = 'posts'): string
    {
        $src = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $src) {
            throw new RuntimeException('Not a valid image.');
        }
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w > self::MAX_WIDTH) {
            $nh = (int) round($h * self::MAX_WIDTH / $w);
            $dst = imagecreatetruecolor(self::MAX_WIDTH, $nh);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, self::MAX_WIDTH, $nh, $w, $h);
            imagedestroy($src);
            $src = $dst;
        }
        ob_start();
        imagewebp($src, null, 82);
        $bytes = ob_get_clean();
        imagedestroy($src);

        $path = $dir.'/'.now()->format('Y/m').'/'.Str::random(32).'.webp';
        Storage::disk(config('filesystems.media_disk', 'public'))->put($path, $bytes, 'public');

        return $path;
    }
}
