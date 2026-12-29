<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\StorePasswordResetNotification;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new StorePasswordResetNotification((string) $token));
    }

    protected $fillable = [
        'name', 'phone', 'email', 'password', 'role', 'role_id', 'is_active',
        'last_login_at', 'password_changed_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
        ];
    }

    public function roleModel()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function isAdmin(): bool
    {
        if ($this->role === 'admin') {
            return true;
        }
        return $this->role_id !== null;
    }

    public function isSuperAdmin(): bool
    {
        if ($this->relationLoaded('roleModel')) {
            return $this->roleModel?->isSuperAdmin() ?? false;
        }
        // Fallback without eager load
        $role = $this->roleModel()->first();
        return $role?->isSuperAdmin() ?? false;
    }

    public function hasPermission(string $permission): bool
    {
        $role = $this->relationLoaded('roleModel') ? $this->roleModel : $this->roleModel()->first();
        if (! $role) {
            // Legacy fallback: old admins get full access
            return $this->role === 'admin';
        }
        return $role->hasPermission($permission);
    }

    /**
     * @return array<int, string>
     */
    public function permissionKeys(): array
    {
        $role = $this->relationLoaded('roleModel') ? $this->roleModel : $this->roleModel()->first();
        if (! $role) {
            return $this->role === 'admin' ? self::allPermissionKeys() : [];
        }
        if ($role->isSuperAdmin()) {
            return self::allPermissionKeys();
        }
        return array_values(array_unique(array_filter($role->permissions ?? [], 'is_string')));
    }

    public static function allPermissionKeys(): array
    {
        return [
            'products.view', 'products.edit',
            'orders.view', 'orders.edit',
            'builds.manage',
            'coupons.manage',
            'users.manage',
            'roles.manage',
            'settings.manage',
            'shipping.manage',
            'categories.manage',
            'brands.manage',
            'attributes.manage',
            'platforms.manage',
        ];
    }

    public function cart()
    {
        return $this->hasOne(Cart::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function builds()
    {
        return $this->hasMany(Build::class);
    }
}
