<?php

namespace App\Models;

use App\Enums\PostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Post extends Model
{
    use HasFactory, SoftDeletes;

    /** Fields a revision snapshot captures and can restore. */
    public const VERSIONED = ['kicker', 'title', 'summary', 'body', 'byline', 'image_caption', 'category_id', 'subcategory_id', 'place_id'];

    protected $fillable = [
        'category_id', 'subcategory_id', 'place_id', 'author_id', 'kicker', 'title', 'summary', 'body', 'byline',
        'image_path', 'image_caption', 'image_credit', 'meta_title', 'photocard_path', 'is_breaking', 'breaking_until', 'pin_slot', 'pinned_until',
    ];

    protected function casts(): array
    {
        return [
            'status' => PostStatus::class,
            'published_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'breaking_until' => 'datetime',
            'pinned_until' => 'datetime',
            'is_breaking' => 'boolean',
        ];
    }

    public function category() { return $this->belongsTo(Category::class); }
    public function subcategory() { return $this->belongsTo(Category::class, 'subcategory_id'); }
    public function place() { return $this->belongsTo(Place::class); }
    public function author() { return $this->belongsTo(User::class, 'author_id'); }
    public function editor() { return $this->belongsTo(User::class, 'editor_id'); }
    public function revisions() { return $this->hasMany(PostRevision::class)->latest('id'); }

    /** Readers only ever see published posts whose time has come. */
    public function scopeLive(Builder $q): Builder
    {
        return $q->where('status', PostStatus::Published)->where('published_at', '<=', now());
    }

    public function isLive(): bool
    {
        return $this->status === PostStatus::Published && $this->published_at && $this->published_at->lte(now());
    }

    /** Numeric permalink: never breaks when the headline changes. */
    public function url(): string
    {
        return route('article', ['category' => $this->category->slug, 'post' => $this->id]);
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk(config('filesystems.media_disk', 'public'))->url($this->image_path) : null;
    }

    public function snapshot(?User $by, string $note): PostRevision
    {
        return $this->revisions()->create([
            'user_id' => $by?->id,
            'note' => $note,
            'snapshot' => $this->only(self::VERSIONED),
        ]);
    }
}
