<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
	/** display_name steht in JSON-Ausgaben (DataTables) zur Verfügung. */
	protected $appends = ['display_name'];

	protected $casts = [
		'eintritt' => 'datetime',
		'kuendigung' => 'datetime',
		'approved' => 'boolean',
		'newsletter_opt_out' => 'boolean',
		'onboarding_checklist' => 'array',
		'welcome_mail_sent_at' => 'datetime',
		'exit_mail_sent_at' => 'datetime',
	];

    /** Mitgliedsart (members.mitgliedsstatus = member_types.code). */
    public function type()
    {
        return $this->belongsTo(MemberType::class, 'mitgliedsstatus', 'code');
    }

    /** Legacy-Platzhalter für Personen-Datensätze ohne Firma. */
    protected const PERSON_FIRMA_PLACEHOLDERS = ['', '__pKred', 'natürliche Person'];

    /**
     * Ist dieser Datensatz eine natürliche Person (kein Firmenname, Anzeigename aus der Hauptperson)?
     * Maßgeblich ist die Art der Mitgliedsart; Datensätze ohne Firmenname gelten ebenfalls als Person.
     */
    public function isPerson(): bool
    {
        if (in_array(trim((string) $this->firma), self::PERSON_FIRMA_PLACEHOLDERS, true)) {
            return true;
        }

        return (bool) MemberType::findByCode($this->mitgliedsstatus)?->isPerson();
    }

    /** Werden für diese Mitgliedsart Beitragsrechnungen erstellt? */
    public function isBillable(): bool
    {
        $type = MemberType::findByCode($this->mitgliedsstatus);

        return (bool) ($type && $type->billable && !$type->is_system);
    }

    public function isDebitor(): bool
    {
        return $this->mitgliedsstatus === MemberType::DEBITOR;
    }

    public function isKreditor(): bool
    {
        return $this->mitgliedsstatus === MemberType::KREDITOR;
    }

    /** Hauptperson: bei Personen-Mitgliedern der persönliche Kontakt (e), sonst der Hauptkontakt (f). */
    public function mainPerson(): ?Person
    {
        $persons = $this->relationLoaded('persons') ? $this->persons : $this->persons()->get();
        $order = $this->isPerson() ? ['e', 'f'] : ['f', 'e'];
        foreach ($order as $type) {
            $found = $persons->firstWhere('type', $type);
            if ($found) {
                return $found;
            }
        }

        return null;
    }

    /**
     * Empfänger für Rechnungen/Mahnungen: abweichender Rechnungskontakt (b), sonst bei Personen die Person (e),
     * bei Organisationen der Hauptkontakt (f).
     */
    public function billingContact(): ?Person
    {
        $persons = $this->relationLoaded('persons') ? $this->persons : $this->persons()->get();
        $order = $this->isPerson() ? ['b', 'e', 'f'] : ['b', 'f', 'e'];
        foreach ($order as $type) {
            $found = $persons->firstWhere('type', $type);
            if ($found) {
                return $found;
            }
        }

        return null;
    }

    /** Anzeigename: Firma bzw. bei Personen "Titel Vorname Nachname" der Hauptperson. */
    public function getDisplayNameAttribute(): string
    {
        if (!$this->isPerson()) {
            return (string) $this->firma;
        }

        $person = $this->mainPerson();
        if ($person) {
            $name = trim(implode(' ', array_filter([
                trim((string) $person->titel),
                trim((string) $person->vorname),
                trim((string) $person->nachname),
            ], fn ($v) => $v !== '')));
            if ($name !== '') {
                return $name;
            }
        }

        $firma = trim((string) $this->firma);

        return !in_array($firma, self::PERSON_FIRMA_PLACEHOLDERS, true) ? $firma : (string) $this->kurzname;
    }

    /** Name der Mitgliedsart (Fallback: Code). */
    public function getTypeNameAttribute(): string
    {
        return MemberType::findByCode($this->mitgliedsstatus)?->name ?? (string) $this->mitgliedsstatus;
    }

    public function persons()
    {
        return $this->hasMany(Person::class, 'memberID');
    }

    public function bills()
    {
        return $this->hasMany(Bill::class, 'memberID');
    }

	public function tasks()
	{
		return $this->hasMany(MemberTask::class, 'member_id');
	}

	public function auditLogs()
	{
		return $this->hasMany(MemberAuditLog::class, 'member_id');
	}

	public function changeRequests()
	{
		return $this->hasMany(MemberChangeRequest::class, 'member_id');
	}

	public function sepaMandates()
	{
		return $this->hasMany(SepaMandate::class, 'member_id');
	}

	public function contributionChanges()
	{
		return $this->hasMany(ContributionChange::class, 'member_id');
	}

	public static function statusLabel(?string $status): string
	{
		return match ($status) {
			'a' => 'gekündigt',
			'b' => 'ausgeschieden',
			'c' => 'insolvent',
			'd' => 'aktiv',
			'e' => 'passiv',
			'f' => 'nicht zugewiesen',
			default => (string) $status,
		};
	}
}
