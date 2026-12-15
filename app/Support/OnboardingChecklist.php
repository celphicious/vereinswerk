<?php

namespace App\Support;

class OnboardingChecklist
{
    /**
     * @return array<string, string> key => Label
     */
    public static function items(): array
    {
        return [
            'antrag' => 'Antrag vollständig',
            'satzung' => 'Satzung zur Kenntnis genommen',
            'einwilligung' => 'Einwilligungen / Datenschutz',
            'bankdaten' => 'Bankdaten geprüft',
            'kontakte' => 'Kontakte vollständig',
            'freigabe' => 'Aufnahme freigegeben',
        ];
    }

    /**
     * @param  array<string, mixed>|null  $stored
     * @return array<string, bool>
     */
    public static function normalize(?array $stored): array
    {
        $out = [];
        foreach (array_keys(self::items()) as $key) {
            $out[$key] = (bool) ($stored[$key] ?? false);
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>|null  $stored
     */
    public static function progress(?array $stored): array
    {
        $normalized = self::normalize($stored);
        $done = count(array_filter($normalized));
        $total = count($normalized);

        return [
            'done' => $done,
            'total' => $total,
            'percent' => $total > 0 ? (int) round(($done / $total) * 100) : 0,
            'complete' => $done === $total && $total > 0,
        ];
    }
}
