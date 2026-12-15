import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import inject from '@rollup/plugin-inject';

/**
 * UMD-Builds (datepicker o.ä.) sehen im Rollup-Kontext `exports` und rufen
 * dann `require('jquery')` auf – im Browser-ESM fehlt require.
 * → immer den Browser-Zweig (factory(jQuery)) nutzen.
 */
function forceJqueryBrowserUmd() {
    return {
        name: 'vw-force-jquery-browser-umd',
        enforce: 'pre',
        transform(code, id) {
            if (!id.includes('node_modules')) {
                return null;
            }
            // Nur Datepicker: Select/Toggle kommen mit Inject klar, Datepicker fällt
            // wegen `typeof exports === 'object'` fälschlich in den require()-Zweig.
            if (!id.includes('bootstrap-datepicker')) {
                return null;
            }
            if (!code.includes('typeof exports') && !code.includes('typeof module')) {
                return null;
            }
            const patched = code
                .replace(/typeof\s+exports\s*===\s*['"]object['"]/g, 'false')
                .replace(/typeof\s+module\s*===\s*['"]object['"]/g, 'false');
            if (patched === code) {
                return null;
            }
            return { code: patched, map: null };
        },
    };
}

export default defineConfig({
    plugins: [
        forceJqueryBrowserUmd(),
        inject({
            $: 'jquery',
            jQuery: 'jquery',
        }),
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    resolve: {
        dedupe: ['jquery'],
    },
    optimizeDeps: {
        include: [
            'jquery',
            'bootstrap',
            'bootstrap-select',
            'bootstrap4-toggle',
            'bootstrap-datepicker',
            'popper.js',
        ],
    },
});
