<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class ContributionChange extends Model
{
    protected $fillable = [
        'member_id',
        'effective_on',
        'from_mitgliedsstatus',
        'to_mitgliedsstatus',
        'custom_beitrag',
        'status',
        'note',
        'created_by',
        'applied_at',
    ];

    protected $casts = [
        'effective_on' => 'date',
        'applied_at' => 'datetime',
        'custom_beitrag' => 'decimal:2',
    ];

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_APPLIED = 'applied';
    public const STATUS_CANCELLED = 'cancelled';

    /** Marker in note für automatischen Mitgliedsart-Wechsel (member_types.converts_to_code). */
    public const AUTO_MARKER = 'auto:type-conversion';

    /** Älterer Marker (früher: Startup → OK), wird weiterhin erkannt. */
    public const LEGACY_AUTO_MARKER = 'auto:startup-graduation';

    public function member()
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function isAutoConversion(): bool
    {
        $note = (string) $this->note;

        return str_contains($note, self::AUTO_MARKER) || str_contains($note, self::LEGACY_AUTO_MARKER);
    }

    /**
     * Effektiver Mitgliedstyp und optionaler Sonderbeitrag zum Stichtag.
     *
     * @return array{mitgliedsstatus: string, custom_beitrag: float|null, change: self|null}
     */
    public static function resolveFor(Member $member, Carbon|string $asOf): array
    {
        $asOf = $asOf instanceof Carbon ? $asOf->copy()->startOfDay() : Carbon::parse($asOf)->startOfDay();

        $change = self::query()
            ->where('member_id', $member->id)
            ->whereIn('status', [self::STATUS_SCHEDULED, self::STATUS_APPLIED])
            ->whereDate('effective_on', '<=', $asOf)
            ->orderByDesc('effective_on')
            ->orderByDesc('id')
            ->first();

        if ($change) {
            return [
                'mitgliedsstatus' => $change->to_mitgliedsstatus,
                'custom_beitrag' => $change->custom_beitrag !== null ? (float) $change->custom_beitrag : null,
                'change' => $change,
            ];
        }

        return [
            'mitgliedsstatus' => (string) $member->mitgliedsstatus,
            'custom_beitrag' => null,
            'change' => null,
        ];
    }
}
