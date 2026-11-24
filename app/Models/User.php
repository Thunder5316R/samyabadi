<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'default_byline', 'locale', 'is_active'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool { return $this->role === Role::Admin; }

    public function canEdit(): bool { return in_array($this->role, [Role::Editor, Role::Admin], true); }

    public function hasTwoFactor(): bool { return $this->two_factor_confirmed_at !== null && $this->two_factor_secret; }

    public function posts(): HasMany { return $this->hasMany(Post::class, 'author_id'); }

    public function trustedDevices(): HasMany { return $this->hasMany(TrustedDevice::class); }
}
