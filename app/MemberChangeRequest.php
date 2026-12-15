<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class MemberChangeRequest extends Model
{
    protected $fillable = [
        'member_id',
        'person_id',
        'access_token_id',
        'task_id',
        'status',
        'payload',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected $casts = [
        'payload' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public function member()
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function person()
    {
        return $this->belongsTo(Person::class, 'person_id');
    }

    public function task()
    {
        return $this->belongsTo(MemberTask::class, 'task_id');
    }
}
