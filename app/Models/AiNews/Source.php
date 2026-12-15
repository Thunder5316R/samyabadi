<?php

namespace App\Models\AiNews;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Source extends Model
{
    protected $table = 'ai_sources';

    protected $fillable = ['name', 'homepage_url', 'feed_url', 'is_active', 'terms_note'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'terms_confirmed_at' => 'datetime',
            'last_test_at' => 'datetime',
            'last_discovered_at' => 'datetime',
            'last_test_report' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(DiscoveredItem::class, 'source_id');
    }

    /** Discovery runs only for sources that are switched on, have a feed, and whose terms an admin has reviewed. */
    public function canDiscover(): bool
    {
        return $this->is_active && $this->feed_url && $this->terms_confirmed_at;
    }
}
