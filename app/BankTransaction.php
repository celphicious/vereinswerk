<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class BankTransaction extends Model
{
    protected $fillable = [
        'booking_date',
        'value_date',
        'amount',
        'currency',
        'purpose',
        'counterpart_name',
        'counterpart_iban',
        'source_format',
        'source_hash',
        'status',
        'match_confidence',
        'bill_id',
        'matched_by',
        'matched_at',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'value_date' => 'date',
        'amount' => 'decimal:2',
        'matched_at' => 'datetime',
    ];

    public function bill()
    {
        return $this->belongsTo(Bill::class, 'bill_id');
    }

    public function isIncoming(): bool
    {
        return (float) $this->amount > 0;
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'matched' => 'Zugeordnet',
            'ignored' => 'Ignoriert',
            'unmatched' => 'Ohne Treffer',
            default => 'Zur Prüfung',
        };
    }
}
