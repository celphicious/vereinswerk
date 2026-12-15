<div class="mt-4">
    <p class="vw-label">Angehängte Club-Dokumente</p>
    <p class="mb-2 text-xs text-slate-500">
        Ausgewählte Dateien werden bei jedem Versand dieser Vorlage mitgeschickt, zum Beispiel bei der Willkommens- oder Austrittsmail.
    </p>
    @php
        $selectedIds = collect(old('club_document_ids', isset($template) ? $template->clubDocuments->pluck('id')->all() : []))->map(fn ($id) => (int) $id);
    @endphp
    @forelse($clubDocuments as $document)
        <label class="mb-2 flex items-start gap-2 text-sm text-slate-700">
            <input type="checkbox" name="club_document_ids[]" value="{{ $document->id }}" class="mt-1" @checked($selectedIds->contains($document->id))>
            <span>
                {{ \App\ClubDocument::categoryLabel($document->category) }}: {{ $document->title }}
                @unless($document->is_active)
                    <span class="text-xs text-slate-400">(inaktiv)</span>
                @endunless
            </span>
        </label>
    @empty
        <p class="text-sm text-slate-500">
            Noch keine Dokumente vorhanden.
            <a class="text-vw-deep hover:underline" href="{{ route('documents') }}">Dokumente verwalten</a>
        </p>
    @endforelse
</div>
