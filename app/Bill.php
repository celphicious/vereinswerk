<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bill extends Model
{
	use SoftDeletes;

	protected $casts = [
		'bezahlt' => 'boolean',
		'mahnstufe' => 'integer',
		'letzte_mahnung_am' => 'date',
		'vorab_erinnerung_am' => 'date',
		'bezahlt_am' => 'date',
	];

    public function payPerson()
    {
        return $this->hasOne(Person::class, 'id', 'payPerson');
    }

    public function payMember()
    {
        return $this->hasOne(Member::class, 'id', 'memberID');
    }

	public function mails()
	{
		return $this->belongsToMany(MailLog::class, 'bill_mail_log', 'bill_id', 'mail_id');
	}
	
	public function items()
	{
		return $this->hasMany(BillItem::class);
	}

	public function stornoOf()
	{
		return $this->belongsTo(self::class, 'storno_of');
	}

	public function storniertBy()
	{
		return $this->belongsTo(self::class, 'storniert_by');
	}

	public function auditLogs()
	{
		return $this->hasMany(BillAuditLog::class, 'bill_id');
	}

	public function isFinalized(): bool
	{
		return (int) $this->final === 1;
	}

	public function isStorniert(): bool
	{
		return !empty($this->storniert_by);
	}

	public function isStorno(): bool
	{
		return $this->rechnungstyp === 's' || !empty($this->storno_of);
	}

	public function canBeEdited(): bool
	{
		return !$this->isFinalized() && !$this->isStorniert() && !$this->isStorno();
	}

	public function canBeStornoed(): bool
	{
		return in_array($this->rechnungstyp, ['a', 'b', 'c'], true)
			&& !$this->isStorniert()
			&& !$this->isStorno();
	}

	public function scopeOpenItems($query)
	{
		// Stornos sind keine offenen Forderungen (auch bei negativem Betrag).
		return $query->whereIn('rechnungstyp', ['a', 'b', 'c'])
			->where('bezahlt', false)
			->whereNull('storniert_by');
	}

	public function bruttoBetrag(): float
	{
		return (float) $this->betrag + (float) $this->steuer;
	}

	public function daysOverdue(): int
	{
		if (empty($this->faelligdatum)) {
			return 0;
		}
		$days = (int) \Carbon\Carbon::parse($this->faelligdatum)->startOfDay()
			->diffInDays(now()->startOfDay(), false);
		return max(0, $days);
	}

	public function isOverdue(): bool
	{
		return $this->daysOverdue() > 0;
	}

	public static function mahnstufeLabel(int $stufe): string
	{
		return match ($stufe) {
			1 => 'Zahlungserinnerung',
			2 => '1. Mahnung',
			3 => '2. Mahnung (letzte Mahnung)',
			default => 'Keine Mahnung versendet',
		};
	}

	public function suggestedMahnstufe(): int
	{
		$days = $this->daysOverdue();
		if ($days <= 0) {
			return 0;
		}
		if ($days > 28) {
			return 3;
		}
		if ($days > 14) {
			return 2;
		}
		return 1;
	}
}
