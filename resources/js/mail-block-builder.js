export function registerMailBlockBuilder(Alpine) {
    Alpine.data('mailBlockBuilder', (config) => ({
        blocks: [],
        renderedHtml: '',
        previewLoading: false,
        previewTimer: null,
        previewUrl: config.previewUrl,
        blocksInputName: config.blocksInputName,
        bodyInputName: config.bodyInputName,
        showBodyInput: config.showBodyInput,
        includeBlocksInput: config.includeBlocksInput !== false,
        blockTypes: [
            { type: 'heading', label: 'Überschrift' },
            { type: 'text', label: 'Text' },
            { type: 'image', label: 'Bild' },
            { type: 'button', label: 'Button' },
            { type: 'divider', label: 'Trenner' },
            { type: 'spacer', label: 'Abstand' },
        ],
        _idCounter: 0,
        _submitting: false,

        init() {
            const initial = Array.isArray(config.initialBlocks) ? config.initialBlocks : [];
            this.blocks = initial.map((block) => this.normalizeBlock(block));
            if (this.blocks.length === 0) {
                this.addBlock('text');
            }
            this.schedulePreview();
            window.addEventListener('mail-blocks-load', (event) => {
                if (event.detail?.blocks) {
                    this.setBlocks(event.detail.blocks);
                }
            });

            const form = this.$el.closest('form');
            if (form) {
                form.addEventListener('submit', async (event) => {
                    if (this._submitting) {
                        return;
                    }
                    event.preventDefault();
                    await this.refreshPreview();
                    this._submitting = true;
                    form.submit();
                });
            }
        },

        normalizeBlock(block) {
            const copy = { ...block, _id: ++this._idCounter };
            if (copy.type === 'heading' && !copy.level) {
                copy.level = 2;
            }
            if (copy.type === 'spacer' && !copy.height) {
                copy.height = 'md';
            }
            return copy;
        },

        defaultBlock(type) {
            const base = { _id: ++this._idCounter, type };
            switch (type) {
                case 'heading':
                    return { ...base, text: '', level: 2 };
                case 'text':
                    return { ...base, text: '' };
                case 'image':
                    return { ...base, url: '', alt: '' };
                case 'button':
                    return { ...base, text: '', url: '' };
                case 'spacer':
                    return { ...base, height: 'md' };
                case 'divider':
                default:
                    return base;
            }
        },

        addBlock(type) {
            this.blocks.push(this.defaultBlock(type));
            this.schedulePreview();
        },

        removeBlock(index) {
            this.blocks.splice(index, 1);
            this.schedulePreview();
        },

        moveBlock(index, direction) {
            const target = index + direction;
            if (target < 0 || target >= this.blocks.length) {
                return;
            }
            const item = this.blocks.splice(index, 1)[0];
            this.blocks.splice(target, 0, item);
            this.schedulePreview();
        },

        blockLabel(type) {
            const found = this.blockTypes.find((item) => item.type === type);
            return found ? found.label : type;
        },

        exportBlocks() {
            return this.blocks.map((block) => {
                const { _id, ...rest } = block;
                return rest;
            });
        },

        blocksJson() {
            return JSON.stringify(this.exportBlocks());
        },

        schedulePreview() {
            clearTimeout(this.previewTimer);
            this.previewTimer = setTimeout(() => this.refreshPreview(), 350);
        },

        async refreshPreview() {
            this.previewLoading = true;
            try {
                const response = await fetch(this.previewUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({ blocks: this.blocksJson() }),
                });
                if (!response.ok) {
                    return this.renderedHtml;
                }
                const data = await response.json();
                this.renderedHtml = data.html || '';
                const frame = this.$refs.previewFrame;
                if (frame) {
                    frame.srcdoc = this.renderedHtml;
                }
            } catch (e) {
                console.warn('Preview failed', e);
            } finally {
                this.previewLoading = false;
            }

            return this.renderedHtml;
        },

        setBlocks(newBlocks) {
            this.blocks = (Array.isArray(newBlocks) ? newBlocks : []).map((block) => this.normalizeBlock(block));
            if (this.blocks.length === 0) {
                this.addBlock('text');
            }
            this.schedulePreview();
        },

        getRenderedHtml() {
            return this.renderedHtml;
        },
    }));
}
