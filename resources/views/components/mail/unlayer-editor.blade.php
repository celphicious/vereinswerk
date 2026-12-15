@props([
    'designInputName' => 'design',
    'bodyInputName' => 'body',
    'initialDesign' => null,
    'initialBody' => null,
    'minHeight' => '680px',
    'includeDesignInput' => true,
    'editorId' => 'unlayer-editor-' . uniqid(),
])

<div class="unlayer-editor-wrapper overflow-hidden rounded-lg border border-slate-200 bg-white" {{ $attributes }}>
    @if($includeDesignInput)
        <input type="hidden" name="{{ $designInputName }}" id="{{ $editorId }}-design" value="">
    @endif
    <input type="hidden" name="{{ $bodyInputName }}" id="{{ $editorId }}-body" value="">
    <div id="{{ $editorId }}" style="min-height: {{ $minHeight }}; height: {{ $minHeight }};"></div>
</div>

@once
    @push('headscript')
        <script src="https://editor.unlayer.com/embed.js"></script>
    @endpush
@endonce

@push('scripts')
<script>
(function () {
    const editorId = @js($editorId);
    const projectId = @js(config('services.unlayer.project_id'));
    const initialDesign = @js($initialDesign);
    const initialBody = @js($initialBody);
    const includeDesignInput = @js($includeDesignInput);
    let ready = false;

    function htmlToPlain(html) {
        const tmp = document.createElement('div');
        tmp.innerHTML = html || '';
        tmp.querySelectorAll('script,style,head,title,meta,link').forEach(function (el) {
            el.remove();
        });
        return (tmp.textContent || tmp.innerText || '')
            .replace(/\u00a0/g, ' ')
            .replace(/[ \t]+\n/g, '\n')
            .replace(/\n{3,}/g, '\n\n')
            .trim();
    }

    function buildTextDesign(text) {
        const plain = htmlToPlain(text);
        const lines = plain.split(/\n+/).map(function (l) { return l.trim(); }).filter(Boolean);
        if (lines.length === 0) {
            lines.push('');
        }
        return {
            body: {
                rows: lines.map(function (line) {
                    return {
                        cells: [1],
                        columns: [{
                            contents: [{
                                type: 'text',
                                values: { text: line, containerPadding: '10px' },
                            }],
                        }],
                    };
                }),
            },
        };
    }

    function setHiddenFields(design, html) {
        if (includeDesignInput) {
            const designEl = document.getElementById(editorId + '-design');
            if (designEl) {
                designEl.value = JSON.stringify(design);
            }
        }
        const bodyEl = document.getElementById(editorId + '-body');
        if (bodyEl) {
            bodyEl.value = html || '';
        }
    }

    function initUnlayer() {
        if (typeof unlayer === 'undefined') {
            setTimeout(initUnlayer, 100);
            return;
        }

        const options = {
            id: editorId,
            displayMode: 'email',
            locale: 'de-DE',
        };
        if (projectId) {
            const parsed = parseInt(projectId, 10);
            if (!isNaN(parsed)) {
                options.projectId = parsed;
            }
        }

        unlayer.init(options);
        ready = true;

        if (initialDesign) {
            unlayer.loadDesign(initialDesign);
        } else if (initialBody) {
            unlayer.loadDesign(buildTextDesign(initialBody));
        }

        const container = document.getElementById(editorId);
        const form = container ? container.closest('form') : null;
        if (form) {
            form.addEventListener('submit', function (e) {
                if (form.dataset.unlayerExported === '1') {
                    form.dataset.unlayerExported = '0';
                    return;
                }
                e.preventDefault();
                unlayer.exportHtml(function (data) {
                    const bodyHtml = (data.chunks && data.chunks.body)
                        ? data.chunks.body
                        : data.html;
                    setHiddenFields(data.design, bodyHtml);
                    form.dataset.unlayerExported = '1';
                    form.requestSubmit();
                });
            });
        }

        window.addEventListener('unlayer-load-design', function (ev) {
            if (!ready) return;
            const detail = ev.detail || {};
            if (detail.design) {
                unlayer.loadDesign(detail.design);
            } else if (detail.body) {
                unlayer.loadDesign(buildTextDesign(String(detail.body)));
            }
        });
    }

    window.vwBuildUnlayerTextDesign = buildTextDesign;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initUnlayer);
    } else {
        initUnlayer();
    }
})();
</script>
@endpush
