<?php

namespace App;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Konfigurierbare Mitgliedsart (z. B. "Ordentliches Mitglied", "Ermäßigt", "Ehrenmitglied").
 *
 * Der {@see MemberType::$code} ist der in `members.mitgliedsstatus` gespeicherte Wert.
 * System-Typen (`is_system`) sind Buchhaltungskontakte bzw. Platzhalter und keine echten
 * Mitgliedsarten: Debitor (DB), Kreditor (KR) und "nicht zugeordnet" (NEU).
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property string $kind person|organization
 * @property string|float $annual_fee
 * @property bool $billable
 * @property bool $prorate_first_year
 * @property string|null $converts_to_code
 * @property int|null $converts_after_months
 * @property bool $public_signup
 * @property string|null $color
 * @property int $sort_order
 * @property bool $active
 * @property bool $is_system
 */
class MemberType extends Model
{
    public const KIND_PERSON = 'person';
    public const KIND_ORGANIZATION = 'organization';

    /** Debitor (Buchhaltungskontakt, kein Mitglied). */
    public const DEBITOR = 'DB';

    /** Kreditor (Buchhaltungskontakt, kein Mitglied). */
    public const KREDITOR = 'KR';

    /** Noch keiner Mitgliedsart zugeordnet (ersetzt die früheren Codes OM/NM). */
    public const UNASSIGNED = 'NEU';

    protected $fillable = [
        'code', 'name', 'description', 'kind', 'annual_fee', 'billable', 'prorate_first_year',
        'converts_to_code', 'converts_after_months', 'public_signup', 'color', 'sort_order',
        'active', 'is_system',
    ];

    protected $casts = [
        'annual_fee' => 'decimal:2',
        'billable' => 'boolean',
        'prorate_first_year' => 'boolean',
        'converts_after_months' => 'integer',
        'public_signup' => 'boolean',
        'sort_order' => 'integer',
        'active' => 'boolean',
        'is_system' => 'boolean',
    ];

    /** Standard-Badgefarbe, falls keine hinterlegt ist. */
    public const DEFAULT_COLOR = '#64748b';

    /**
     * Definitionen der System-Typen (werden von Migration und Preset-Service immer angelegt).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function systemDefinitions(): array
    {
        $base = [
            'kind' => self::KIND_ORGANIZATION,
            'annual_fee' => 0,
            'billable' => false,
            'prorate_first_year' => false,
            'converts_to_code' => null,
            'converts_after_months' => null,
            'public_signup' => false,
            'active' => true,
            'is_system' => true,
        ];

        return [
            $base + ['code' => self::DEBITOR, 'name' => 'Debitor', 'description' => 'Buchhaltungskontakt für Ausgangsrechnungen (kein Mitglied).', 'color' => '#0e7490', 'sort_order' => 9001],
            $base + ['code' => self::KREDITOR, 'name' => 'Kreditor', 'description' => 'Buchhaltungskontakt für Eingangsrechnungen (kein Mitglied).', 'color' => '#9a3412', 'sort_order' => 9002],
            $base + ['code' => self::UNASSIGNED, 'name' => 'Nicht zugeordnet', 'description' => 'Noch keiner Mitgliedsart zugeordnet (z. B. Altbestand).', 'color' => '#94a3b8', 'sort_order' => 9003],
        ];
    }

    /** @return string[] */
    public static function systemCodes(): array
    {
        return [self::DEBITOR, self::KREDITOR, self::UNASSIGNED];
    }

    /**
     * Alle Mitgliedsarten nach Code (pro Request/Job zwischengespeichert, wird bei Änderungen verworfen).
     *
     * @return \Illuminate\Support\Collection<string, self>
     */
    public static function map(): \Illuminate\Support\Collection
    {
        return app()->bound('member_types.map')
            ? app('member_types.map')
            : static::query()->get()->keyBy('code');
    }

    public static function findByCode(?string $code): ?self
    {
        if ($code === null || $code === '') {
            return null;
        }

        return static::map()->get($code);
    }

    protected static function booted(): void
    {
        $forget = fn () => app()->forgetInstance('member_types.map');
        static::saved($forget);
        static::deleted($forget);
    }

    /** Anzeigename zu einem Code (Fallback: der Code selbst). */
    public static function nameFor(?string $code): string
    {
        $type = self::findByCode($code);

        return $type ? $type->name : (string) $code;
    }

    /** Ob für einen Code Beitragsrechnungen erstellt werden (unbekannte Codes: nein). */
    public static function codeIsBillable(?string $code): bool
    {
        $type = self::findByCode($code);

        return $type !== null && $type->billable && !$type->is_system;
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class, 'mitgliedsstatus', 'code');
    }

    public function convertsTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'converts_to_code', 'code');
    }

    public function isPerson(): bool
    {
        return $this->kind === self::KIND_PERSON;
    }

    public function isOrganization(): bool
    {
        return $this->kind === self::KIND_ORGANIZATION;
    }

    public function badgeColor(): string
    {
        return $this->color ?: self::DEFAULT_COLOR;
    }

    /** Aktive, echte Mitgliedsarten (ohne System-Typen). */
    public function scopeSelectable(Builder $query): Builder
    {
        return $query->where('is_system', false)->where('active', true);
    }

    /** Typen, für die Beitragsrechnungen erstellt werden. */
    public function scopeBillable(Builder $query): Builder
    {
        return $query->where('billable', true)->where('is_system', false);
    }

    public function scopePublicSignup(Builder $query): Builder
    {
        return $query->selectable()->where('public_signup', true);
    }

    /** Echte Mitgliedsarten (inkl. deaktivierter), ohne System-Typen. */
    public function scopeMembership(Builder $query): Builder
    {
        return $query->where('is_system', false);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Mitgliedsart-Codes, die zu einem Kind (person|organization) gehören – inkl. System-Typen
     * bei $withSystem.
     *
     * @return string[]
     */
    public static function codesOfKind(string $kind, bool $withSystem = false): array
    {
        return static::query()
            ->where('kind', $kind)
            ->when(!$withSystem, fn ($q) => $q->where('is_system', false))
            ->pluck('code')
            ->all();
    }
}
