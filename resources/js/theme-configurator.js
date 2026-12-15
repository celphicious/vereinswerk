/**
 * Alpine-Komponente für den Farbschema-Konfigurator (Seite "Erscheinungsbild",
 * später auch im Web-Setup-Assistenten).
 *
 * Zustand: preset, colors{ink,deep,…}, primary, accent, sidebar, radius.
 * Die Blade-Komponenten <x-theme.preset-gallery> und <x-theme.preview> lesen diesen Zustand
 * aus dem umgebenden x-data="vwTheme({...})".
 */
export default function registerThemeConfigurator(Alpine) {
    const HEX = /^#[0-9a-f]{6}$/i;

    const luminance = (hex) => {
        const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255)
            .map((v) => (v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4));
        return 0.2126 * r + 0.7152 * g + 0.0722 * b;
    };
    const contrast = (a, b) => {
        const [hi, lo] = [luminance(a), luminance(b)].sort((x, y) => y - x);
        return (hi + 0.05) / (lo + 0.05);
    };
    const cssVars = (colors) => Object.entries(colors)
        .map(([k, v]) => `--vw-${k.replace('_', '-')}:${v}`).join(';');

    Alpine.data('vwTheme', (cfg) => ({
        presets: cfg.presets,
        tokens: cfg.tokens,
        pairs: cfg.pairs,
        sidebarStyles: cfg.sidebarStyles,
        radii: cfg.radii,
        deriveUrl: cfg.deriveUrl ?? null,
        preset: cfg.current.preset,
        colors: { ...cfg.current.colors },
        primary: cfg.current.primary,
        accent: cfg.current.accent,
        sidebar: cfg.current.sidebar_style,
        radius: cfg.current.radius,
        showAdvanced: false,
        importText: '',
        importError: '',
        notice: '',
        _timer: null,

        get previewStyle() {
            return cssVars(this.colors);
        },

        get checks() {
            const resolve = (v) => (v.startsWith('#') ? v : this.colors[v]);
            return this.pairs.map(([label, fg, bg, min]) => {
                const ratio = contrast(resolve(fg), resolve(bg));
                return { label, min, ratio: Math.round(ratio * 100) / 100, ok: ratio >= min };
            });
        },

        get failing() {
            return this.checks.filter((c) => !c.ok);
        },

        get presetName() {
            return this.preset === 'custom' ? 'Eigenes Schema' : (this.presets[this.preset]?.name ?? '');
        },

        miniStyle(p) {
            return cssVars(p.colors);
        },

        selectPreset(id) {
            const p = this.presets[id];
            if (!p) return;
            this.preset = id;
            this.colors = { ...p.colors };
            this.primary = p.colors.deep;
            this.accent = p.colors.accent;
            this.sidebar = p.sidebar_style;
        },

        /** Primär-/Akzentfarbe geändert → Palette serverseitig ableiten (gleiche Logik wie ThemeService). */
        baseChanged() {
            this.preset = 'custom';
            if (!HEX.test(this.primary) || !HEX.test(this.accent) || !this.deriveUrl) return;
            clearTimeout(this._timer);
            this._timer = setTimeout(async () => {
                const url = `${this.deriveUrl}?primary=${encodeURIComponent(this.primary)}&accent=${encodeURIComponent(this.accent)}`;
                try {
                    const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    if (res.ok) {
                        this.colors = (await res.json()).colors;
                    }
                } catch (e) { /* offline: Vorschau bleibt unverändert */ }
            }, 120);
        },

        tokenChanged(token, value) {
            this.colors[token] = value;
            this.preset = 'custom';
        },

        exportData() {
            return {
                vereinswerk_theme: 1,
                name: this.presetName,
                preset: this.preset,
                primary: this.primary,
                accent: this.accent,
                colors: this.colors,
                sidebar_style: this.sidebar,
                radius: this.radius,
            };
        },

        download() {
            const blob = new Blob([JSON.stringify(this.exportData(), null, 2)], { type: 'application/json' });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'vereinswerk-farbschema.json';
            a.click();
            URL.revokeObjectURL(a.href);
        },

        importJson(text) {
            this.importError = '';
            this.notice = '';
            try {
                const d = JSON.parse(text);
                if (!d || !d.vereinswerk_theme || typeof d.colors !== 'object') throw new Error('Keine Vereinswerk-Schemadatei.');
                const colors = {};
                for (const t of Object.keys(this.tokens)) {
                    const v = String(d.colors[t] ?? '');
                    if (!HEX.test(v)) throw new Error(`Ungültige Farbe für "${t}".`);
                    colors[t] = v.toUpperCase();
                }
                this.colors = colors;
                this.preset = 'custom';
                this.primary = HEX.test(d.primary ?? '') ? d.primary : colors.deep;
                this.accent = HEX.test(d.accent ?? '') ? d.accent : colors.accent;
                if (this.sidebarStyles[d.sidebar_style]) this.sidebar = d.sidebar_style;
                if (this.radii[d.radius]) this.radius = d.radius;
                this.notice = 'Schema geladen – zum Übernehmen bitte speichern.';
                this.importText = '';
            } catch (e) {
                this.importError = e.message || 'Die Datei konnte nicht gelesen werden.';
            }
        },

        importFile(event) {
            const file = event.target.files[0];
            if (!file) return;
            file.text().then((t) => this.importJson(t));
            event.target.value = '';
        },
    }));
}
