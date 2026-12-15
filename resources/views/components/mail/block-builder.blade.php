@props([
    'initialBlocks' => [],
    'blocksInputName' => 'blocks',
    'bodyInputName' => 'body',
    'previewUrl' => null,
    'showBodyInput' => true,
    'includeBlocksInput' => true,
])

@php
    $previewUrl = $previewUrl ?? route('mailTemplates.preview');
@endphp

<div
    x-data="mailBlockBuilder({
        initialBlocks: @js($initialBlocks ?: []),
        previewUrl: @js($previewUrl),
        blocksInputName: @js($blocksInputName),
        bodyInputName: @js($bodyInputName),
        showBodyInput: @js($showBodyInput),
        includeBlocksInput: @js($includeBlocksInput),
    })"
    x-init="init()"
    class="mail-block-builder space-y-4"
    {{ $attributes }}
>
    @if($includeBlocksInput)
        <input type="hidden" :name="blocksInputName" :value="blocksJson()">
    @endif
    @if($showBodyInput)
        <input type="hidden" :name="bodyInputName" :value="renderedHtml">
    @endif

    <div class="flex flex-wrap gap-2">
        <span class="text-xs font-medium uppercase tracking-wide text-slate-500 self-center mr-1">Block hinzufügen:</span>
        <template x-for="def in blockTypes" :key="def.type">
            <button type="button" class="vw-btn vw-btn-ghost !py-1 !text-xs" @click="addBlock(def.type)" x-text="def.label"></button>
        </template>
    </div>

    <div class="space-y-3" x-show="blocks.length === 0">
        <p class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-4 text-sm text-slate-500">
            Noch keine Blöcke. Fügen Sie Text, Überschrift, Bild oder Button hinzu.
        </p>
    </div>

    <template x-for="(block, index) in blocks" :key="block._id">
        <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wide text-vw-deep" x-text="blockLabel(block.type)"></span>
                <div class="flex flex-wrap gap-1">
                    <button type="button" class="vw-btn vw-btn-ghost !py-1 !px-2 !text-xs" @click="moveBlock(index, -1)" :disabled="index === 0" title="Nach oben">↑</button>
                    <button type="button" class="vw-btn vw-btn-ghost !py-1 !px-2 !text-xs" @click="moveBlock(index, 1)" :disabled="index === blocks.length - 1" title="Nach unten">↓</button>
                    <button type="button" class="vw-btn vw-btn-danger !py-1 !px-2 !text-xs" @click="removeBlock(index)" title="Löschen">×</button>
                </div>
            </div>

            <template x-if="block.type === 'heading'">
                <div class="space-y-2">
                    <div>
                        <label class="vw-label">Überschrift</label>
                        <input type="text" class="vw-input" x-model="block.text" @input="schedulePreview()" placeholder="Überschrift">
                    </div>
                    <div>
                        <label class="vw-label">Größe</label>
                        <select class="vw-input" x-model.number="block.level" @change="schedulePreview()">
                            <option value="1">Groß (H1)</option>
                            <option value="2">Normal (H2)</option>
                        </select>
                    </div>
                </div>
            </template>

            <template x-if="block.type === 'text'">
                <div>
                    <label class="vw-label">Text</label>
                    <textarea class="vw-input" rows="4" x-model="block.text" @input="schedulePreview()" placeholder="Fließtext – Platzhalter wie @{{name}} möglich"></textarea>
                </div>
            </template>

            <template x-if="block.type === 'image'">
                <div class="grid gap-2 md:grid-cols-2">
                    <div>
                        <label class="vw-label">Bild-URL</label>
                        <input type="url" class="vw-input" x-model="block.url" @input="schedulePreview()" placeholder="https://…">
                    </div>
                    <div>
                        <label class="vw-label">Alternativtext</label>
                        <input type="text" class="vw-input" x-model="block.alt" @input="schedulePreview()" placeholder="Beschreibung">
                    </div>
                </div>
            </template>

            <template x-if="block.type === 'button'">
                <div class="grid gap-2 md:grid-cols-2">
                    <div>
                        <label class="vw-label">Button-Text</label>
                        <input type="text" class="vw-input" x-model="block.text" @input="schedulePreview()" placeholder="z.B. Mehr erfahren">
                    </div>
                    <div>
                        <label class="vw-label">Link-URL</label>
                        <input type="url" class="vw-input" x-model="block.url" @input="schedulePreview()" placeholder="https://…">
                    </div>
                </div>
            </template>

            <template x-if="block.type === 'divider'">
                <p class="text-sm text-slate-500">Horizontale Trennlinie – keine weiteren Einstellungen.</p>
            </template>

            <template x-if="block.type === 'spacer'">
                <div>
                    <label class="vw-label">Abstand</label>
                    <select class="vw-input" x-model="block.height" @change="schedulePreview()">
                        <option value="sm">Klein</option>
                        <option value="md">Mittel</option>
                        <option value="lg">Groß</option>
                    </select>
                </div>
            </template>
        </div>
    </template>

    <div>
        <div class="mb-2 flex items-center justify-between gap-2">
            <label class="vw-label !mb-0">Live-Vorschau</label>
            <span class="text-xs text-slate-400" x-show="previewLoading">Aktualisiere …</span>
        </div>
        <div class="overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
            <iframe
                x-ref="previewFrame"
                class="h-[420px] w-full bg-white"
                title="E-Mail-Vorschau"
                sandbox="allow-same-origin"
            ></iframe>
        </div>
    </div>
</div>
