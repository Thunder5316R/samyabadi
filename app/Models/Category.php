<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['parent_id', 'name', 'slug', 'position', 'show_on_home'];

    protected function casts(): array
    {
        return ['show_on_home' => 'boolean'];
    }

    public function parent() { return $this->belongsTo(Category::class, 'parent_id'); }

    public function children() { return $this->hasMany(Category::class, 'parent_id')->orderBy('position'); }

    public function posts() { return $this->hasMany(Post::class); }

    public function scopeTop($q) { return $q->whereNull('parent_id')->orderBy('position'); }
}
