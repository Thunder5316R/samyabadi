<?php

namespace App\Models\AiNews;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Report extends Model
{
    protected $table = 'ai_reports';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'body' => 'array', 'key_facts' => 'array', 'sources' => 'array', 'single_source_claims' => 'array',
            'conflicts' => 'array', 'unverified_claims' => 'array', 'warnings' => 'array', 'copy_check' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(DiscoveredItem::class, 'ai_report_items', 'report_id', 'item_id');
    }

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }

    public function post(): BelongsTo { return $this->belongsTo(Post::class); }
}
