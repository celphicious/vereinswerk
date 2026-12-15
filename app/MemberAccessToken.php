<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MemberAccessToken extends Model
{
    protected $fillable = [
        'member_id',
        'person_id',
        'token_hash',
        'expires_at',
        'used_at',
        'revoked_at',
        'created_by',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function person()
    {
        return $this->belongsTo(Person::class, 'person_id');
    }

    public function isValid(): bool
    {
        if ($this->revoked_at) {
            return false;
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * @return array{0: self, 1: string} model + plain token
     */
    public static function issue(int $memberId, int $personId, int $daysValid = 30, ?int $createdBy = null): array
    {
        $plain = Str::random(64);
        $token = self::create([
            'member_id' => $memberId,
            'person_id' => $personId,
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->addDays($daysValid),
            'created_by' => $createdBy,
        ]);

        return [$token, $plain];
    }

    public static function findValidByPlain(string $plain): ?self
    {
        $token = self::query()
            ->where('token_hash', hash('sha256', $plain))
            ->first();

        if (!$token || !$token->isValid()) {
            return null;
        }

        return $token;
    }

    public function url(string $plain): string
    {
        return url('/selbstauskunft/'.$plain);
    }
}
