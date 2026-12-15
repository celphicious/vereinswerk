<?php

namespace App\Services;

use App\MemberType;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Vorlagen (Presets) für Mitgliedsarten aus config/member_type_presets.php.
 *
 * Stabile Schnittstelle (auch für den Web-Setup-Assistenten):
 *
 *  - all(): array
 *      Alle Vorlagen als [key => ['key', 'name', 'description', 'types' => [Typ-Arrays]]].
 *  - apply(string $key, bool $replace = false): void
 *      Legt die Mitgliedsarten der Vorlage an. Die System-Typen (DB, KR, NEU) werden immer angelegt.
 *      Ohne $replace werden vorhandene Codes nicht angetastet (nur fehlende Typen ergänzt).
 *      Mit $replace werden vorhandene Typen gleichen Codes überschrieben und nicht in der Vorlage
 *      enthaltene Typen gelöscht bzw. – wenn ihnen Mitglieder zugeordnet sind – deaktiviert.
 *      Unbekannte Vorlage: InvalidArgumentException.
 *
 * Das Anlegen ist idempotent.
 */
class MemberTypePresetService
{
    /**
     * @return array<string, array{key: string, name: string, description: string, types: array<int, array<string, mixed>>}>
     */
    public function all(): array
    {
        $result = [];
        foreach ((array) config('member_type_presets.presets', []) as $key => $preset) {
            $result[$key] = [
                'key' => $key,
                'name' => (string) ($preset['name'] ?? $key),
                'description' => (string) ($preset['description'] ?? ''),
                'types' => array_values((array) ($preset['types'] ?? [])),
            ];
        }

        return $result;
    }

    public function apply(string $key, bool $replace = false): void
    {
        $presets = $this->all();
        if (!isset($presets[$key])) {
            throw new InvalidArgumentException("Unbekannte Vorlage für Mitgliedsarten: {$key}");
        }

        DB::transaction(function () use ($presets, $key, $replace) {
            $this->ensureSystemTypes();

            $types = $presets[$key]['types'];
            $presetCodes = [];
            $nextSort = (int) MemberType::query()->membership()->max('sort_order');

            foreach ($types as $index => $def) {
                $code = (string) $def['code'];
                if (in_array($code, MemberType::systemCodes(), true)) {
                    continue;
                }
                $presetCodes[] = $code;

                $attributes = [
                    'code' => $code,
                    'name' => $def['name'],
                    'description' => $def['description'] ?? null,
                    'kind' => $def['kind'] ?? MemberType::KIND_PERSON,
                    'annual_fee' => $def['annual_fee'] ?? 0,
                    'billable' => (bool) ($def['billable'] ?? true),
                    'prorate_first_year' => (bool) ($def['prorate_first_year'] ?? true),
                    'converts_to_code' => $def['converts_to_code'] ?? null,
                    'converts_after_months' => $def['converts_after_months'] ?? null,
                    'public_signup' => (bool) ($def['public_signup'] ?? false),
                    'color' => $def['color'] ?? null,
                    'active' => true,
                    'is_system' => false,
                ];

                $existing = MemberType::query()->where('code', $code)->first();
                if ($existing) {
                    if ($replace && !$existing->is_system) {
                        $existing->update($attributes + ['sort_order' => ($index + 1) * 10]);
                    }
                    continue;
                }

                $nextSort = $replace ? ($index + 1) * 10 : $nextSort + 10;
                MemberType::create($attributes + ['sort_order' => $nextSort]);
            }

            if ($replace) {
                $leftover = MemberType::query()->membership()->whereNotIn('code', $presetCodes)->get();
                $sort = 1000;
                foreach ($leftover as $type) {
                    if ($type->members()->exists()) {
                        $type->update(['active' => false, 'sort_order' => $sort += 10]);
                    } else {
                        $type->delete();
                    }
                }
            }
        });
    }

    /** Legt Debitor, Kreditor und "nicht zugeordnet" an bzw. stellt deren Systemwerte wieder her. */
    public function ensureSystemTypes(): void
    {
        foreach (MemberType::systemDefinitions() as $def) {
            MemberType::query()->updateOrCreate(['code' => $def['code']], $def);
        }
    }
}
