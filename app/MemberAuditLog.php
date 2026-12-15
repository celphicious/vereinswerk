<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class MemberAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['member_id', 'user_id', 'action', 'meta', 'created_at'];

    protected $casts = [
        'meta' => 'array',
        'created_at' => 'datetime',
    ];

    public static function record(?int $memberId, string $action, array $meta = []): self
    {
        return self::create([
            'member_id' => $memberId,
            'user_id' => Auth::id(),
            'action' => $action,
            'meta' => $meta,
            'created_at' => now(),
        ]);
    }

    public function member()
    {
        return $this->belongsTo(Member::class, 'member_id');
    }
}
