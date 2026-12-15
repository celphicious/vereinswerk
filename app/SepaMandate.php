<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class SepaMandate extends Model
{
    protected $fillable = [
        'member_id',
        'person_id',
        'access_token_id',
        'mandate_reference',
        'creditor_id',
        'iban',
        'bic',
        'account_holder',
        'signed_on',
        'signed_name',
        'status',
        'valid_from',
        'valid_until',
        'notes',
        'source',
        'mandate_text',
        'mandate_text_hash',
        'consent_ip',
        'consent_user_agent',
        'otp_verified_at',
        'revoked_at',
        'revoked_via',
        'created_by',
    ];

    protected $casts = [
        'signed_on' => 'date',
        'valid_from' => 'date',
        'valid_until' => 'date',
        'otp_verified_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public const STATUSES = [
        'pending' => 'Ausstehend',
        'active' => 'Aktiv',
        'revoked' => 'Widerrufen',
        'expired' => 'Abgelaufen',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function person()
    {
        return $this->belongsTo(Person::class, 'person_id');
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUSES[$status] ?? $status;
    }

    public function isActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        if ($this->valid_until && $this->valid_until->isPast()) {
            return false;
        }

        return true;
    }
}
