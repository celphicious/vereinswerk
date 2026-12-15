@extends('layouts.app')

@section('heading', 'Dokumente')
@section('subheading', 'Satzung, Protokolle und weitere Anhänge für den Mailversand')

@section('content')
<div class="grid gap-6 lg:grid-cols-5">
    <div class="vw-panel p-5 lg:col-span-2">
        <h3 class="text-base font-semibold text-vw-ink">Neues Dokument</h3>
        <p class="mt-1 text-sm text-slate-500">Pro Kategorie zählt die neueste Version als aktiv (für Mail-Checkboxen).</p>
        <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="vw-form mt-4 space-y-3">
            @csrf
            <div>
                <label class="control-label" for="title">Titel</label>
                <input id="title" name="title" type="text" class="form-control" required value="{{ old('title') }}">
            </div>
            <div>
                <label class="control-label" for="category">Kategorie</label>
                <select id="category" name="category" class="form-control" required>
                    @foreach($categories as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="control-label" for="file">Datei</label>
                <input id="file" name="file" type="file" class="input-file" required>
            </div>
            <label class="flex items-start gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_public" value="1" class="mt-1">
                <span>Im Selbstauskunfts-Portal sichtbar</span>
            </label>
            <button type="submit" class="vw-btn vw-btn-primary">Hochladen</button>
        </form>

        <div class="mt-6">
            <h4 class="text-sm font-semibold text-vw-ink">Aktive Versionen</h4>
            <ul class="mt-2 space-y-1 text-sm text-slate-600">
                @forelse($latest as $cat => $doc)
                    <li><span class="font-medium text-vw-ink">{{ $categories[$cat] ?? $cat }}:</span> {{ $doc->title }}</li>
                @empty
                    <li>Noch keine aktiven Dokumente.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="vw-panel overflow-hidden lg:col-span-3">
        <div class="vw-table-wrap">
            <table class="table table-bordered w-full">
                <thead>
                    <tr>
                        <th>Titel</th>
                        <th>Kategorie</th>
                        <th>Status</th>
                        <th>Portal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($documents as $doc)
                        <tr>
                            <td>
                                <div class="font-medium text-vw-ink">{{ $doc->title }}</div>
                                <div class="text-xs text-slate-500">{{ $doc->original_name }} · {{ $doc->created_at?->format('d.m.Y H:i') }}</div>
                            </td>
                            <td>{{ $categories[$doc->category] ?? $doc->category }}</td>
                            <td>
                                @if($doc->is_active)
                                    <span class="text-green-700">aktiv</span>
                                @else
                                    <span class="text-slate-400">ersetzt</span>
                                @endif
                            </td>
                            <td>{{ $doc->is_public ? 'sichtbar' : 'intern' }}</td>
                            <td>
                                <div class="vw-action-group">
                                    <a class="vw-action" href="{{ route('documents.download', $doc->id) }}" title="Download"><i class="fas fa-download"></i></a>
                                    <form method="POST" action="{{ route('documents.togglePublic', $doc->id) }}">@csrf<button class="vw-action" title="Portal-Sichtbarkeit"><i class="fas fa-eye"></i></button></form>
                                    <form method="POST" action="{{ route('documents.destroy', $doc->id) }}" onsubmit="return confirm('Dokument wirklich löschen?');">@csrf<button class="vw-action" title="Löschen"><i class="fas fa-trash"></i></button></form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-slate-500">Keine Dokumente vorhanden.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
