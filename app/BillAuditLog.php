<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class BillAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['bill_id', 'user_id', 'action', 'meta', 'created_at'];

    protected $casts = [
        'meta' => 'array',
        'created_at' => 'datetime',
    ];

    public static function record(?int $billId, string $action, array $meta = []): self
    {
        return self::create([
            'bill_id' => $billId,
            'user_id' => Auth::id(),
            'action' => $action,
            'meta' => $meta,
            'created_at' => now(),
        ]);
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class, 'bill_id');
    }
}
