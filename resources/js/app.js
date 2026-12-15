import './bootstrap';
import './bootstrap-table-expandable';
import Alpine from 'alpinejs';
import registerThemeConfigurator from './theme-configurator';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;

document.addEventListener('alpine:init', () => {
    registerThemeConfigurator(Alpine);

    Alpine.data('flashToast', (timeout = 5000) => ({
        show: true,
        init() {
            if (timeout > 0) {
                setTimeout(() => {
                    this.show = false;
                }, timeout);
            }
        },
    }));

    // Tooltips außerhalb von overflow:hidden-Panels (Teleport + fixed)
    Alpine.data('vwTip', () => ({
        tipOpen: false,
        style: {},
        _onReposition: null,
        init() {
            this._onReposition = () => {
                if (this.tipOpen) {
                    this.reposition();
                }
            };
        },
        destroy() {
            this.unbindReposition();
        },
        open() {
            this.tipOpen = true;
            this.$nextTick(() => {
                this.reposition();
                // Nach x-show Layout: tatsächliche Tip-Höhe messen
                requestAnimationFrame(() => this.reposition());
                this.bindReposition();
            });
        },
        close() {
            this.tipOpen = false;
            this.unbindReposition();
        },
        toggle() {
            if (this.tipOpen) {
                this.close();
            } else {
                this.open();
            }
        },
        bindReposition() {
            window.addEventListener('scroll', this._onReposition, true);
            window.addEventListener('resize', this._onReposition);
        },
        unbindReposition() {
            window.removeEventListener('scroll', this._onReposition, true);
            window.removeEventListener('resize', this._onReposition);
        },
        reposition() {
            const el = this.$refs.trigger;
            if (!el) {
                return;
            }
            const rect = el.getBoundingClientRect();
            const tipWidth = 224; // w-56
            const gap = 8;
            const tipEl = this.$refs.tip;
            const tipHeight = tipEl?.offsetHeight || 72;
            let left = rect.left + rect.width / 2 - tipWidth / 2;
            left = Math.max(8, Math.min(left, window.innerWidth - tipWidth - 8));

            const spaceBelow = window.innerHeight - rect.bottom;
            const placeAbove = spaceBelow < tipHeight + gap && rect.top > spaceBelow;
            const top = placeAbove
                ? Math.max(8, rect.top - tipHeight - gap)
                : rect.bottom + gap;

            this.style = {
                top: `${top}px`,
                left: `${left}px`,
            };
        },
    }));
});

Alpine.start();

function refreshIcons(root = document) {
    createIcons({ icons, attrs: { 'stroke-width': 1.75 }, root });
}

document.addEventListener('DOMContentLoaded', () => {
    refreshIcons();

    if (window.$) {
        // Dropdowns an body: sonst Clip durch overflow auf .vw-form-section / Panels
        if ($.fn.selectpicker) {
            if ($.fn.selectpicker.Constructor?.DEFAULTS) {
                $.fn.selectpicker.Constructor.DEFAULTS.container = 'body';
            }
            $('.selectpicker').selectpicker({ container: 'body' });
        }
        if ($.fn.datepicker) {
            if ($.fn.datepicker.defaults) {
                $.fn.datepicker.defaults.container = 'body';
            }
            $('.datepicker').datepicker({
                language: 'de',
                format: 'dd.mm.yyyy',
                autoclose: true,
                todayHighlight: true,
                container: 'body',
            });
        }
    }

    // Lucide-Icons nach dynamischen DOM-Änderungen (DataTables, Alpine) neu zeichnen
    const iconObserver = new MutationObserver((mutations) => {
        const needsRefresh = mutations.some((mutation) =>
            [...mutation.addedNodes].some(
                (node) =>
                    node.nodeType === 1 &&
                    (node.matches?.('[data-lucide]') || node.querySelector?.('[data-lucide]'))
            )
        );
        if (needsRefresh) {
            refreshIcons();
        }
    });
    iconObserver.observe(document.body, { childList: true, subtree: true });
});

document.addEventListener('vw:icons', () => refreshIcons());

window.vwRefreshIcons = refreshIcons;
