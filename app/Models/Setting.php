<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    public $incrementing = false;
    protected $primaryKey = 'key';
    protected $keyType = 'string';
    public const CREATED_AT = null;
    protected $fillable = ['key', 'value'];

    /** Keys whose values are encrypted at rest and never echoed back to the admin screen. */
    public const SECRET = ['facebook_page_token'];

    public const PUBLIC_KEYS = ['editor', 'publisher', 'address', 'phone', 'email', 'facebook_url'];

    public static function get(string $key, ?string $default = null): ?string
    {
        $all = Cache::rememberForever('settings.all', fn () => static::pluck('value', 'key')->all());
        $v = $all[$key] ?? null;
        if ($v === null || $v === '') {
            return $default;
        }

        return in_array($key, self::SECRET, true) ? Crypt::decryptString($v) : $v;
    }

    public static function put(string $key, ?string $value): void
    {
        $stored = ($value !== null && $value !== '' && in_array($key, self::SECRET, true)) ? Crypt::encryptString($value) : $value;
        static::updateOrCreate(['key' => $key], ['value' => $stored]);
        Cache::forget('settings.all');
    }

    public static function has(string $key): bool
    {
        return static::get($key) !== null;
    }
}
