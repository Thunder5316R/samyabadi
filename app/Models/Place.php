<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Place extends Model
{
    public $timestamps = false;

    protected $fillable = ['parent_id', 'level', 'name', 'slug'];

    public function parent() { return $this->belongsTo(Place::class, 'parent_id'); }

    public function children() { return $this->hasMany(Place::class, 'parent_id')->orderBy('id'); }

    /** [division, district, upazila] names, top-down. */
    public function chain(): array
    {
        $out = [];
        for ($p = $this; $p; $p = $p->parent) {
            array_unshift($out, $p);
        }

        return $out;
    }

    /** Ids of this place and everything beneath it (for "my area" filtering). */
    public function descendantIds(): array
    {
        $ids = [$this->id];
        $frontier = [$this->id];
        while ($frontier) {
            $frontier = static::whereIn('parent_id', $frontier)->pluck('id')->all();
            $ids = array_merge($ids, $frontier);
        }

        return $ids;
    }
}
