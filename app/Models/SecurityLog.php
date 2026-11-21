<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Append-only audit trail. Rows can be created, never changed or removed. */
class SecurityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'event', 'severity', 'ip', 'user_agent', 'meta'];

    protected function casts(): array
    {
        return ['meta' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Security log entries are immutable.'));
        static::deleting(fn () => throw new LogicException('Security log entries cannot be deleted.'));
    }

    public static function record(string $event, ?User $user = null, array $meta = [], string $severity = 'info'): self
    {
        $req = request();

        return static::create([
            'user_id' => $user?->id,
            'event' => $event,
            'severity' => $severity,
            'ip' => $req?->ip(),
            'user_agent' => substr((string) $req?->userAgent(), 0, 255),
            'meta' => $meta ?: null,
        ]);
    }

    public function user() { return $this->belongsTo(User::class); }
}
