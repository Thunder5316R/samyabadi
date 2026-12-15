<?php

namespace App\Models\AiNews;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiscoveredItem extends Model
{
    protected $table = 'ai_discovered_items';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'extracted_at' => 'datetime'];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class, 'source_id');
    }

    public static function hashUrl(string $url): string
    {
        $url = preg_replace('/#.*$/', '', $url);
        $url = preg_replace('/([?&])utm_[^=&]+=[^&]*/', '$1', $url);

        return hash('sha256', strtolower(rtrim(rtrim($url, '?&'), '/')));
    }
}
