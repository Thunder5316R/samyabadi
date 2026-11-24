<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Webhook extends Model
{
    public const EVENTS = ['post.published', 'breaking.created', 'epaper.uploaded'];

    protected $fillable = ['url', 'secret', 'events', 'is_active'];

    protected $hidden = ['secret'];

    protected function casts(): array
    {
        return ['secret' => 'encrypted', 'events' => 'array', 'is_active' => 'boolean', 'last_delivery_at' => 'datetime'];
    }
}
