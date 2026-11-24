<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class AdSlot extends Model
{
    protected $fillable = ['key', 'name', 'size', 'type', 'image_path', 'link_url', 'adsense_client', 'adsense_slot', 'is_active', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public const DEFAULTS = [
        'header' => ['হেডার লিডারবোর্ড', '৯৭০×৯০ · মোবাইলে ৩২০×১০০'],
        'sidebar' => ['সাইডবার', '৩০০×২৫০'],
        'in_article' => ['আর্টিকেলের ভেতরে', '৩০০×২৫০'],
        'home_grid' => ['প্রচ্ছদ গ্রিড', '৩০০×২৫০'],
    ];

    public function isLive(): bool
    {
        if (! $this->is_active || ($this->starts_at && $this->starts_at->isFuture()) || ($this->ends_at && $this->ends_at->isPast())) {
            return false;
        }

        return $this->type === 'adsense' ? (bool) ($this->adsense_client && $this->adsense_slot) : (bool) $this->image_path;
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk(config('filesystems.media_disk', 'public'))->url($this->image_path) : null;
    }

    public static function live(string $key): ?self
    {
        static $cache = [];
        if (! array_key_exists($key, $cache)) {
            $s = static::where('key', $key)->first();
            $cache[$key] = $s && $s->isLive() ? $s : null;
        }

        return $cache[$key];
    }
}
