<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'actor_id', 'target_user_id', 'action', 'meta', 'ip', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function target()
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public static function record(string $action, ?int $actorId, ?int $targetUserId = null, array $meta = [], ?string $ip = null): self
    {
        return static::create([
            'action' => $action,
            'actor_id' => $actorId,
            'target_user_id' => $targetUserId,
            'meta' => $meta ?: null,
            'ip' => $ip,
            'created_at' => now(),
        ]);
    }
}
