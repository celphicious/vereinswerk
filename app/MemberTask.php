<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class MemberTask extends Model
{
    protected $fillable = [
        'member_id',
        'title',
        'body',
        'type',
        'source_key',
        'status',
        'due_on',
        'created_by',
        'resolved_by',
        'resolved_at',
        'meta',
    ];

    protected $casts = [
        'due_on' => 'date',
        'resolved_at' => 'datetime',
        'meta' => 'array',
    ];

    public const STATUS_OPEN = 'open';
    public const STATUS_DONE = 'done';
    public const STATUS_DISMISSED = 'dismissed';

    public function member()
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public static function upsertSystem(
        string $sourceKey,
        string $title,
        ?int $memberId = null,
        ?string $body = null,
        ?string $dueOn = null,
        array $meta = [],
        string $type = 'system',
        bool $reopenIfClosed = false
    ): self {
        $task = self::query()->where('source_key', $sourceKey)->first();
        if ($task) {
            if ($task->status !== self::STATUS_OPEN && !$reopenIfClosed) {
                return $task;
            }

            $task->fill([
                'title' => $title,
                'body' => $body,
                'due_on' => $dueOn,
                'meta' => $meta,
                'member_id' => $memberId,
                'type' => $type,
                'status' => self::STATUS_OPEN,
                'resolved_at' => null,
                'resolved_by' => null,
            ])->save();

            return $task;
        }

        return self::create([
            'member_id' => $memberId,
            'title' => $title,
            'body' => $body,
            'type' => $type,
            'source_key' => $sourceKey,
            'status' => self::STATUS_OPEN,
            'due_on' => $dueOn,
            'created_by' => Auth::id(),
            'meta' => $meta,
        ]);
    }

    public function resolve(string $status = self::STATUS_DONE): void
    {
        $this->status = $status;
        $this->resolved_by = Auth::id();
        $this->resolved_at = now();
        $this->save();
    }
}
