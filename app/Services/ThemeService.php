<?php

namespace App\Services;

use App\Setting;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Erscheinungsbild (Farbschema, Sidebar-Stil, Eckenradius) der Anwendung.
 *
 * Das Schema besteht aus neun Farb-Tokens, die zur Laufzeit als CSS-Variablen
 * (--vw-ink, --vw-deep, ...) ausgegeben werden. Gespeichert wird in der
 * settings-Tabelle (theme_preset, theme_custom, theme_sidebar_style, theme_radius).
 *
 * Alle Presets sind so abgestimmt, dass Text/Hintergrund-Paarungen mindestens
 * WCAG AA (4.5:1) erreichen – siehe contrastChecks().
 */
class ThemeService
{
    public const SETTING_PRESET = 'theme_preset';

    public const SETTING_CUSTOM = 'theme_custom';

    public const SETTING_SIDEBAR = 'theme_sidebar_style';

    public const SETTING_RADIUS = 'theme_radius';

    public const DEFAULT_PRESET = 'ozean';

    public const CUSTOM = 'custom';

    public const CACHE_KEY = 'vw.theme.state';

    /** Farb-Tokens in fester Reihenfolge; Bezeichnung für die Oberfläche. */
    public const TOKENS = [
        'ink' => 'Dunkel (Überschriften, Sidebar)',
        'deep' => 'Primär (Buttons, Links)',
        'bright' => 'Hell-Akzent (Fokus, Verlauf)',
        'soft' => 'Zart (Hervorhebungen)',
        'mist' => 'Seitenhintergrund',
        'line' => 'Linien & Rahmen',
        'accent' => 'Akzentfarbe',
        'sidebar_from' => 'Sidebar Anfang',
        'sidebar_to' => 'Sidebar Ende',
    ];

    public const SIDEBAR_STYLES = [
        'gradient' => 'Farbverlauf',
        'solid' => 'Einfarbig',
        'light' => 'Hell',
    ];

    public const RADII = [
        'eckig' => 'Eckig',
        'normal' => 'Normal',
        'rund' => 'Rund',
    ];

    // ------------------------------------------------------------------
    // Presets
    // ------------------------------------------------------------------

    /**
     * @return array<string, array{name: string, description: string, colors: array<string,string>, sidebar_style: string}>
     */
    public function presets(): array
    {
        $defs = [
            'ozean' => ['Ozean', 'Blau und Indigo – der klassische Vereinswerk-Look.', '#2C67AE', '#B45309', 'gradient', [
                'ink' => '#2F277E', 'deep' => '#2C67AE', 'bright' => '#469DDD',
                'soft' => '#93C0E7', 'mist' => '#F4F7FB', 'line' => '#D7E6F5',
            ]],
            'wald' => ['Wald', 'Ruhiges Grün, natürlich und vertrauenswürdig.', '#2F7D4F', '#9A5B13', 'gradient', []],
            'petrol' => ['Petrol', 'Kühles Blaugrün, modern und sachlich.', '#0E7490', '#B4531F', 'gradient', []],
            'bordeaux' => ['Bordeaux', 'Tiefes Weinrot, klassisch und edel.', '#9B2247', '#8A6A12', 'gradient', []],
            'sonnenuntergang' => ['Sonnenuntergang', 'Warmes Orange mit Amber, freundlich und lebendig.', '#C2410C', '#8A5A00', 'gradient', []],
            'violett' => ['Violett', 'Kräftiges Violett, kreativ und selbstbewusst.', '#6D3FC4', '#0F766E', 'gradient', []],
            'graphit' => ['Graphit', 'Neutrales Grau, zurückhaltend und zeitlos.', '#475569', '#0369A1', 'solid', [
                'ink' => '#1F2937', 'mist' => '#F5F6F8', 'line' => '#DCE0E6', 'soft' => '#CBD2DC', 'bright' => '#64748B',
            ]],
            'sportlich-rot' => ['Sportlich Rot', 'Dynamisches Rot auf dunklem Anthrazit.', '#C41E2E', '#1D4ED8', 'solid', [
                'ink' => '#2A1215',
            ]],
            'himmel' => ['Himmel', 'Hell und luftig mit heller Sidebar.', '#0369A1', '#C2410C', 'light', []],
        ];

        $out = [];
        foreach ($defs as $id => [$name, $desc, $primary, $accent, $style, $override]) {
            $colors = array_replace($this->fromBaseColors($primary, $accent), $override);
            if (isset($override['ink']) && !isset($override['sidebar_from'])) {
                $colors['sidebar_from'] = $colors['ink'];
            }
            $out[$id] = [
                'name' => $name,
                'description' => $desc,
                'colors' => $colors,
                'sidebar_style' => $style,
            ];
        }

        return $out;
    }

    // ------------------------------------------------------------------
    // Aktuelles Schema
    // ------------------------------------------------------------------

    /**
     * Aktuell gespeichertes Schema (gecacht).
     *
     * @return array{preset: string, name: string, colors: array<string,string>, primary: string, accent: string, sidebar_style: string, radius: string}
     */
    public function current(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn () => $this->loadFromSettings());
        } catch (\Throwable $e) {
            return $this->defaultState();
        }
    }

    public function defaultState(): array
    {
        $presets = $this->presets();
        $p = $presets[self::DEFAULT_PRESET];

        return $this->state(self::DEFAULT_PRESET, $p['name'], $p['colors'], $p['sidebar_style'], 'normal');
    }

    private function loadFromSettings(): array
    {
        $presets = $this->presets();
        $id = Setting::value(self::SETTING_PRESET, self::DEFAULT_PRESET);
        $style = Setting::value(self::SETTING_SIDEBAR);
        $radius = Setting::value(self::SETTING_RADIUS, 'normal');
        if (!isset(self::RADII[$radius])) {
            $radius = 'normal';
        }

        if ($id === self::CUSTOM) {
            $custom = json_decode((string) Setting::value(self::SETTING_CUSTOM, ''), true);
            if (is_array($custom) && ($colors = $this->normalizeColors($custom['colors'] ?? [], false)) !== null) {
                $style = isset(self::SIDEBAR_STYLES[$style]) ? $style : 'gradient';

                return $this->state(self::CUSTOM, 'Eigenes Schema', $colors, $style, $radius, $custom['primary'] ?? null, $custom['accent'] ?? null);
            }
            $id = self::DEFAULT_PRESET;
        }

        if (!isset($presets[$id])) {
            $id = self::DEFAULT_PRESET;
        }
        $p = $presets[$id];
        $style = isset(self::SIDEBAR_STYLES[$style]) ? $style : $p['sidebar_style'];

        return $this->state($id, $p['name'], $p['colors'], $style, $radius);
    }

    private function state(string $preset, string $name, array $colors, string $style, string $radius, ?string $primary = null, ?string $accent = null): array
    {
        return [
            'preset' => $preset,
            'name' => $name,
            'colors' => $colors,
            'primary' => $this->normalizeHex($primary) ?? $colors['deep'],
            'accent' => $this->normalizeHex($accent) ?? $colors['accent'],
            'sidebar_style' => $style,
            'radius' => $radius,
        ];
    }

    /**
     * Schema speichern und Cache leeren.
     *
     * @param array{preset?: string, colors?: array<string,string>, primary?: string, accent?: string, sidebar_style?: string, radius?: string} $data
     *
     * @throws InvalidArgumentException bei ungültigen Werten
     */
    public function save(array $data): void
    {
        $presets = $this->presets();
        $preset = (string) ($data['preset'] ?? self::DEFAULT_PRESET);
        if ($preset !== self::CUSTOM && !isset($presets[$preset])) {
            throw new InvalidArgumentException('Unbekanntes Farbschema: '.$preset);
        }

        $style = $data['sidebar_style'] ?? ($presets[$preset]['sidebar_style'] ?? 'gradient');
        if (!isset(self::SIDEBAR_STYLES[$style])) {
            throw new InvalidArgumentException('Ungültiger Sidebar-Stil.');
        }
        $radius = $data['radius'] ?? 'normal';
        if (!isset(self::RADII[$radius])) {
            throw new InvalidArgumentException('Ungültiger Eckenradius.');
        }

        if ($preset === self::CUSTOM) {
            $colors = $this->normalizeColors($data['colors'] ?? [], false);
            if ($colors === null) {
                throw new InvalidArgumentException('Ungültige Farbwerte im eigenen Schema.');
            }
            $this->put(self::SETTING_CUSTOM, json_encode([
                'primary' => $this->normalizeHex($data['primary'] ?? null) ?? $colors['deep'],
                'accent' => $this->normalizeHex($data['accent'] ?? null) ?? $colors['accent'],
                'colors' => $colors,
            ], JSON_UNESCAPED_SLASHES));
        }

        $this->put(self::SETTING_PRESET, $preset);
        $this->put(self::SETTING_SIDEBAR, $style);
        $this->put(self::SETTING_RADIUS, $radius);
        $this->flush();
    }

    /** Auf Ozean zurücksetzen. */
    public function reset(): void
    {
        foreach ([self::SETTING_PRESET, self::SETTING_CUSTOM, self::SETTING_SIDEBAR, self::SETTING_RADIUS] as $key) {
            Setting::where('attribut', $key)->delete();
        }
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::CACHE_KEY.'.css');
    }

    // ------------------------------------------------------------------
    // Ausgabe
    // ------------------------------------------------------------------

    /** CSS-Regel `:root{--vw-ink:#...;...}` für das Inline-<style> im <head> (gecacht). */
    public function cssVariables(): string
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY.'.css', fn () => $this->buildCss($this->current()['colors']));
        } catch (\Throwable $e) {
            return $this->buildCss($this->defaultState()['colors']);
        }
    }

    public function buildCss(array $colors): string
    {
        $css = '';
        foreach (self::TOKENS as $token => $_) {
            $css .= '--vw-'.str_replace('_', '-', $token).':'.($colors[$token] ?? '#000000').';';
        }

        return ':root{'.$css.'}';
    }

    /** Attribute für das <html>-Element (Sidebar-Stil, Radius). */
    public function htmlAttributes(): string
    {
        $c = $this->current();

        return 'data-vw-sidebar="'.e($c['sidebar_style']).'" data-vw-radius="'.e($c['radius']).'"';
    }

    /** Hex-Farben für E-Mails/PDF (dort sind keine CSS-Variablen möglich). */
    public function mailColors(): array
    {
        return $this->current()['colors'];
    }

    // ------------------------------------------------------------------
    // Ableitung & Kontrast
    // ------------------------------------------------------------------

    /**
     * Leitet aus einer Primärfarbe (und optional einer Akzentfarbe) die komplette Palette ab.
     * Primärfarbe und Akzent werden bei Bedarf abgedunkelt, damit weißer Text darauf WCAG AA erreicht.
     *
     * @return array<string,string>
     */
    public function fromBaseColors(string $primary, ?string $accent = null): array
    {
        $primary = $this->normalizeHex($primary);
        if ($primary === null) {
            throw new InvalidArgumentException('Ungültige Primärfarbe.');
        }
        $accentGiven = $accent !== null && trim($accent) !== '';
        $accent = $accentGiven ? $this->normalizeHex($accent) : null;
        if ($accentGiven && $accent === null) {
            throw new InvalidArgumentException('Ungültige Akzentfarbe.');
        }

        [$h, $s, $l] = $this->hexToHsl($primary);

        $mist = $this->hslToHex($h, $this->clamp($s * 0.5, 0.04, 0.35), 0.965);
        $deep = $this->ensureContrast($primary, ['#FFFFFF', $mist], 4.6);
        [, , $dl] = $this->hexToHsl($deep);

        $ink = $this->hslToHex($h, $this->clamp($s * 0.8, 0.05, 0.7), $this->clamp($dl * 0.5, 0.11, 0.25));
        $bright = $this->hslToHex($h, $this->clamp($s, 0.15, 0.85), $this->clamp($dl + 0.14, 0.45, 0.62));
        $bright = $this->ensureContrast($bright, ['#FFFFFF'], 3.0);
        $soft = $this->hslToHex($h, $this->clamp($s * 0.7, 0.1, 0.7), 0.80);
        $line = $this->hslToHex($h, $this->clamp($s * 0.55, 0.05, 0.45), 0.89);

        if ($accent === null) {
            $accent = $this->hslToHex(fmod($h + 180, 360), $this->clamp($s, 0.5, 0.75), 0.4);
        }
        $accent = $this->ensureContrast($accent, ['#FFFFFF'], 4.6);

        return [
            'ink' => $ink,
            'deep' => $deep,
            'bright' => $bright,
            'soft' => $soft,
            'mist' => $mist,
            'line' => $line,
            'accent' => $accent,
            'sidebar_from' => $ink,
            'sidebar_to' => $deep,
        ];
    }

    /**
     * Kontrast-Prüfungen für ein Farbschema (WCAG 2.x).
     *
     * @return list<array{label: string, fg: string, bg: string, min: float, ratio: float, ok: bool}>
     */
    public function contrastChecks(array $colors): array
    {
        $out = [];
        foreach (self::contrastPairs() as [$label, $fg, $bg, $min]) {
            $f = $fg === '#FFFFFF' ? '#FFFFFF' : ($colors[$fg] ?? '#000000');
            $b = $bg === '#FFFFFF' ? '#FFFFFF' : ($colors[$bg] ?? '#FFFFFF');
            $ratio = $this->contrastRatio($f, $b);
            $out[] = ['label' => $label, 'fg' => $f, 'bg' => $b, 'min' => $min, 'ratio' => round($ratio, 2), 'ok' => $ratio >= $min];
        }

        return $out;
    }

    /**
     * Gleiche Paare wie contrastChecks(), für die Oberfläche (JS berechnet live).
     *
     * @return list<array{0: string, 1: string, 2: string, 3: float}>
     */
    public static function contrastPairs(): array
    {
        return [
            ['Weißer Text auf Primärfarbe (Buttons)', '#FFFFFF', 'deep', 4.5],
            ['Weißer Text auf Sidebar-Anfang', '#FFFFFF', 'sidebar_from', 4.5],
            ['Weißer Text auf Sidebar-Ende', '#FFFFFF', 'sidebar_to', 4.5],
            ['Weißer Text auf Akzentfarbe', '#FFFFFF', 'accent', 4.5],
            ['Primärfarbe auf Weiß (Links)', 'deep', '#FFFFFF', 4.5],
            ['Primärfarbe auf Seitenhintergrund', 'deep', 'mist', 4.5],
            ['Dunkelton auf Seitenhintergrund (Überschriften)', 'ink', 'mist', 4.5],
            ['Dunkelton auf zartem Hintergrund (Hinweise)', 'ink', 'soft', 4.5],
        ];
    }

    /** Mischt $hex mit Weiß (Anteil $amount der Farbe, 0–1) – z. B. für zarte Hintergründe in E-Mails. */
    public function tint(string $hex, float $amount): string
    {
        [$r, $g, $b] = $this->hexToRgb($hex);
        $mix = fn (int $c) => (int) round(255 - (255 - $c) * $amount);

        return sprintf('#%02X%02X%02X', $mix($r), $mix($g), $mix($b));
    }

    /** WCAG-Kontrastverhältnis zweier Hex-Farben (1–21). */
    public function contrastRatio(string $a, string $b): float
    {
        $la = $this->luminance($a);
        $lb = $this->luminance($b);
        [$hi, $lo] = $la >= $lb ? [$la, $lb] : [$lb, $la];

        return ($hi + 0.05) / ($lo + 0.05);
    }

    /**
     * Dunkelt $hex schrittweise ab, bis alle Hintergründe das Mindestverhältnis erreichen.
     *
     * @param list<string> $backgrounds
     */
    public function ensureContrast(string $hex, array $backgrounds, float $min): string
    {
        [$h, $s, $l] = $this->hexToHsl($hex);
        $current = $this->normalizeHex($hex);
        for ($i = 0; $i < 100; $i++) {
            $ok = true;
            foreach ($backgrounds as $bg) {
                if ($this->contrastRatio($current, $bg) < $min) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                return $current;
            }
            $l = max(0.0, $l - 0.01);
            $current = $this->hslToHex($h, $s, $l);
        }

        return $current;
    }

    // ------------------------------------------------------------------
    // Export / Import
    // ------------------------------------------------------------------

    public function export(?array $state = null): array
    {
        $state ??= $this->current();

        return [
            'vereinswerk_theme' => 1,
            'name' => $state['name'],
            'preset' => $state['preset'],
            'primary' => $state['primary'],
            'accent' => $state['accent'],
            'colors' => $state['colors'],
            'sidebar_style' => $state['sidebar_style'],
            'radius' => $state['radius'],
        ];
    }

    /**
     * Importiertes JSON prüfen und als Eingabe für save() normalisieren (importiert wird immer als eigenes Schema).
     *
     * @throws InvalidArgumentException
     */
    public function parseImport(string $json): array
    {
        $data = json_decode($json, true);
        if (!is_array($data) || !isset($data['vereinswerk_theme'])) {
            throw new InvalidArgumentException('Keine gültige Vereinswerk-Schemadatei.');
        }
        $colors = $this->normalizeColors($data['colors'] ?? [], false);
        if ($colors === null) {
            throw new InvalidArgumentException('Die Schemadatei enthält ungültige Farbwerte.');
        }

        return [
            'preset' => self::CUSTOM,
            'colors' => $colors,
            'primary' => $this->normalizeHex($data['primary'] ?? null) ?? $colors['deep'],
            'accent' => $this->normalizeHex($data['accent'] ?? null) ?? $colors['accent'],
            'sidebar_style' => isset(self::SIDEBAR_STYLES[$data['sidebar_style'] ?? '']) ? $data['sidebar_style'] : 'gradient',
            'radius' => isset(self::RADII[$data['radius'] ?? '']) ? $data['radius'] : 'normal',
        ];
    }

    /**
     * Alle Tokens als gültige Hex-Farben; bei $strict=false werden fehlende aus der Primärfarbe abgeleitet.
     *
     * @return array<string,string>|null null bei ungültigen Werten
     */
    public function normalizeColors(mixed $colors, bool $strict = true): ?array
    {
        if (!is_array($colors)) {
            return null;
        }
        $out = [];
        foreach (array_keys(self::TOKENS) as $token) {
            if (isset($colors[$token])) {
                $hex = $this->normalizeHex((string) $colors[$token]);
                if ($hex === null) {
                    return null;
                }
                $out[$token] = $hex;
            }
        }
        if (count($out) === count(self::TOKENS)) {
            return $out;
        }
        if ($strict || !isset($out['deep'])) {
            return null;
        }

        return array_replace($this->fromBaseColors($out['deep'], $out['accent'] ?? null), $out);
    }

    // ------------------------------------------------------------------
    // Farbmathematik
    // ------------------------------------------------------------------

    public function normalizeHex(?string $hex): ?string
    {
        if ($hex === null) {
            return null;
        }
        $hex = trim($hex);
        if (preg_match('/^#?([0-9a-f]{3})$/i', $hex, $m)) {
            $hex = preg_replace('/(.)/', '$1$1', $m[1]);

            return '#'.strtoupper($hex);
        }
        if (preg_match('/^#?([0-9a-f]{6})$/i', $hex, $m)) {
            return '#'.strtoupper($m[1]);
        }

        return null;
    }

    /** @return array{0: int, 1: int, 2: int} */
    public function hexToRgb(string $hex): array
    {
        $hex = $this->normalizeHex($hex) ?? '#000000';

        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }

    /** @return array{0: float, 1: float, 2: float} Hue 0–360, Sättigung/Helligkeit 0–1 */
    public function hexToHsl(string $hex): array
    {
        [$r, $g, $b] = array_map(fn ($v) => $v / 255, $this->hexToRgb($hex));
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        $d = $max - $min;
        if ($d == 0.0) {
            return [0.0, 0.0, $l];
        }
        $s = $d / (1 - abs(2 * $l - 1));
        $h = match (true) {
            $max === $r => 60 * fmod((($g - $b) / $d), 6),
            $max === $g => 60 * ((($b - $r) / $d) + 2),
            default => 60 * ((($r - $g) / $d) + 4),
        };
        if ($h < 0) {
            $h += 360;
        }

        return [$h, $s, $l];
    }

    public function hslToHex(float $h, float $s, float $l): string
    {
        $h = fmod(fmod($h, 360) + 360, 360);
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;
        [$r, $g, $b] = match (true) {
            $h < 60 => [$c, $x, 0],
            $h < 120 => [$x, $c, 0],
            $h < 180 => [0, $c, $x],
            $h < 240 => [0, $x, $c],
            $h < 300 => [$x, 0, $c],
            default => [$c, 0, $x],
        };

        return sprintf('#%02X%02X%02X', round(($r + $m) * 255), round(($g + $m) * 255), round(($b + $m) * 255));
    }

    private function luminance(string $hex): float
    {
        $lin = array_map(function ($v) {
            $v /= 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, $this->hexToRgb($hex));

        return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
    }

    private function clamp(float $v, float $min, float $max): float
    {
        return max($min, min($max, $v));
    }

    private function put(string $key, string $value): void
    {
        $row = Setting::where('attribut', $key)->first() ?? new Setting();
        $row->attribut = $key;
        $row->wert = $value;
        $row->save();
    }
}
