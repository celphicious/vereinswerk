<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Bill;
use App\File;
use App\Member;
use App\Person;
use App\User;

class MailLog extends Model
{
	public const STATUS_QUEUED = 'queued';
	public const STATUS_RUNNING = 'running';
	public const STATUS_COMPLETED = 'completed';
	public const STATUS_FAILED = 'failed';
	public const STATUS_AWAITING_FINANCE_APPROVAL = 'awaiting_finance_approval';
	public const STATUS_CANCELLED = 'cancelled';

	protected $casts = [
		'started_at' => 'datetime',
		'completed_at' => 'datetime',
		'approved_at' => 'datetime',
		'submitted_at' => 'datetime',
		'with_bills' => 'boolean',
		'with_self_service_link' => 'boolean',
	];

	public function bills()
    {
        return $this->belongsToMany('App\Bill', 'bill_mail_log', 'mail_id', 'bill_id');
    }
	
	public function recMembers()
    {
        return $this->belongsToMany('App\Member', 'member_mail_log', 'mail_id', 'member_id');
    }
	
	public function recPersons()
    {
        return $this->belongsToMany('App\Person', 'person_mail_log', 'mail_id', 'person_id');
    }
	
	public function attachments()
    {
        return $this->belongsToMany('App\File', 'file_mail_log', 'mail_id', 'file_id');
    }

	public function authorUser()
	{
		return $this->belongsTo(User::class, 'author');
	}

	public function approvedByUser()
	{
		return $this->belongsTo(User::class, 'approved_by');
	}

	public function isAwaitingFinanceApproval(): bool
	{
		return $this->status === self::STATUS_AWAITING_FINANCE_APPROVAL;
	}

	public function canBeApprovedBy(?User $user): bool
	{
		return $user
			&& $user->isFinanzwart()
			&& $this->isAwaitingFinanceApproval();
	}

	public function canBeCancelledBy(?User $user): bool
	{
		if (!$user || !$this->isAwaitingFinanceApproval()) {
			return false;
		}

		return $user->isFinanzwart() || (int) $user->id === (int) $this->author;
	}

	public static function statusLabel(string $status): string
	{
		return match ($status) {
			self::STATUS_QUEUED => 'In Warteschlange',
			self::STATUS_RUNNING => 'Wird versendet',
			self::STATUS_COMPLETED => 'Abgeschlossen',
			self::STATUS_FAILED => 'Fehlgeschlagen',
			self::STATUS_AWAITING_FINANCE_APPROVAL => 'Zur Finanzfreigabe',
			self::STATUS_CANCELLED => 'Zurückgezogen',
			default => $status,
		};
	}

	/**
	 * Beitragsrechnung für ein Mitglied in der Periode dieses Versands.
	 */
	public function billForMember(?int $memberId): ?Bill
	{
		if (!$memberId || empty($this->billperiod)) {
			return null;
		}

		return Bill::query()
			->where('beitragsjahr', $this->billperiod)
			->where('memberID', $memberId)
			->whereIn('rechnungstyp', ['a', 'b', 'c'])
			->whereNull('storniert_by')
			->orderByDesc('id')
			->first();
	}
}
