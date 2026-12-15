@extends('layouts.app')

@section('heading', 'Mitgliedsarten')
@section('subheading', 'Arten der Mitgliedschaft, Jahresbeiträge und automatische Wechsel')

@section('actions')
    <a href="{{ route('memberTypes.create') }}" class="vw-btn vw-btn-primary !py-2 !text-sm">
        <i data-lucide="plus" class="h-4 w-4"></i>
        Neue Mitgliedsart
    </a>
@endsection

@section('content')
<div class="space-y-6"
     x-data="{
        dragId: null,
        reorder() {
            const ids = [...this.$refs.rows.querySelectorAll('[data-type-id]')].map(r => r.dataset.typeId);
            fetch('{{ route('memberTypes.reorder') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                body: JSON.stringify({ order: ids })
            });
        },
        drop(target) {
            const rows = this.$refs.rows;
            const dragged = rows.querySelector('[data-type-id=\'' + this.dragId + '\']');
            if (!dragged || dragged === target) return;
            const after = [...rows.children].indexOf(dragged) < [...rows.children].indexOf(target);
            rows.insertBefore(dragged, after ? target.nextSibling : target);
            this.reorder();
        }
     }">
    <x-ui.list-panel
        title="Mitgliedsarten"
        description="Reihenfolge per Drag &amp; Drop oder mit den Pfeilen ändern. Die Reihenfolge gilt für Formulare und Listen."
        tip="Der Code wird beim Mitglied gespeichert und kann nachträglich nicht geändert werden. Arten mit Mitgliedern lassen sich nur deaktivieren, nicht löschen."
    >
        <div class="vw-table-wrap overflow-x-auto">
            <table class="table table-bordered w-full text-sm">
                <thead>
                    <tr>
                        <th class="w-10"></th>
                        <th>Mitgliedsart</th>
                        <th>Code</th>
                        <th>Art</th>
                        <th class="text-right">Jahresbeitrag</th>
                        <th>Rechnung</th>
                        <th>Automatischer Wechsel</th>
                        <th>Beitritt online</th>
                        <th class="text-right">Mitglieder</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody x-ref="rows">
                    @forelse($types as $type)
                        <tr data-type-id="{{ $type->id }}" draggable="true"
                            @dragstart="dragId = {{ $type->id }}" @dragover.prevent @drop.prevent="drop($el)"
                            class="{{ $type->active ? '' : 'opacity-60' }}">
                            <td class="cursor-move text-center text-slate-400" title="Ziehen zum Sortieren">&#x2630;</td>
                            <td>
                                <x-ui.type-badge :type="$type" />
                                @if($type->description)
                                    <div class="mt-1 max-w-xs text-xs text-slate-500">{{ $type->description }}</div>
                                @endif
                            </td>
                            <td><code>{{ $type->code }}</code></td>
                            <td>{{ $type->isPerson() ? 'Person' : 'Organisation' }}</td>
                            <td class="text-right">{{ number_format((float) $type->annual_fee, 2, ',', '.') }} €</td>
                            <td>
                                @if($type->billable)
                                    ja{{ $type->prorate_first_year ? ', anteilig im Eintrittsjahr' : ', volles Jahr im Eintrittsjahr' }}
                                @else
                                    <span class="text-slate-500">nein (beitragsfrei)</span>
                                @endif
                            </td>
                            <td>
                                @if($type->converts_to_code)
                                    → {{ \App\MemberType::nameFor($type->converts_to_code) }}<br>
                                    <span class="text-xs text-slate-500">nach {{ $type->converts_after_months }} Monaten (zum 1.1.)</span>
                                @else
                                    –
                                @endif
                            </td>
                            <td>{{ $type->public_signup ? 'ja' : 'nein' }}</td>
                            <td class="text-right">{{ $type->members_count }}</td>
                            <td>{{ $type->active ? 'aktiv' : 'deaktiviert' }}</td>
                            <td class="whitespace-nowrap">
                                <div class="flex flex-wrap items-center justify-end gap-1">
                                    <form method="POST" action="{{ route('memberTypes.move', $type->id) }}">
                                        @csrf<input type="hidden" name="direction" value="up">
                                        <button type="submit" class="vw-btn vw-btn-ghost !px-2 !py-1 !text-xs" title="nach oben" @disabled($loop->first)>&uarr;</button>
                                    </form>
                                    <form method="POST" action="{{ route('memberTypes.move', $type->id) }}">
                                        @csrf<input type="hidden" name="direction" value="down">
                                        <button type="submit" class="vw-btn vw-btn-ghost !px-2 !py-1 !text-xs" title="nach unten" @disabled($loop->last)>&darr;</button>
                                    </form>
                                    <a href="{{ route('memberTypes.edit', $type->id) }}" class="vw-btn vw-btn-ghost !px-2 !py-1 !text-xs">Bearbeiten</a>
                                    <form method="POST" action="{{ route('memberTypes.toggle', $type->id) }}">
                                        @csrf
                                        <button type="submit" class="vw-btn vw-btn-ghost !px-2 !py-1 !text-xs">{{ $type->active ? 'Deaktivieren' : 'Aktivieren' }}</button>
                                    </form>
                                    @if($type->members_count === 0)
                                        <form method="POST" action="{{ route('memberTypes.destroy', $type->id) }}" onsubmit="return confirm('Mitgliedsart „{{ $type->name }}“ wirklich löschen?');">
                                            @csrf
                                            <button type="submit" class="vw-btn vw-btn-ghost !px-2 !py-1 !text-xs">Löschen</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-slate-500">Noch keine Mitgliedsarten. Lege eine an oder wende unten eine Vorlage an.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.list-panel>

    <x-ui.list-panel title="Vorlage anwenden" description="Ergänzt fehlende Mitgliedsarten einer Vorlage. Bereits vorhandene Arten bleiben unverändert." tip="Beträge sind Beispielwerte und danach frei änderbar.">
        <form method="POST" action="{{ route('memberTypes.preset') }}" class="flex flex-wrap items-end gap-3 p-5">
            @csrf
            <div>
                <label class="vw-label" for="preset">Vorlage</label>
                <select id="preset" name="preset" class="vw-input">
                    @foreach($presets as $key => $preset)
                        <option value="{{ $key }}">{{ $preset['name'] }} – {{ collect($preset['types'])->pluck('name')->implode(', ') }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="vw-btn vw-btn-ghost !py-2">Vorlage anwenden</button>
        </form>
    </x-ui.list-panel>

    <x-ui.list-panel title="System-Typen" description="Buchhaltungskontakte und Platzhalter – keine Mitgliedsarten, nicht bearbeitbar." tip="Debitoren und Kreditoren werden unter „Debitoren / Kreditoren“ verwaltet.">
        <div class="vw-table-wrap overflow-x-auto">
            <table class="table table-bordered w-full text-sm">
                <thead><tr><th>Typ</th><th>Code</th><th>Beschreibung</th><th class="text-right">Datensätze</th></tr></thead>
                <tbody>
                    @foreach($systemTypes as $type)
                        <tr>
                            <td><x-ui.type-badge :type="$type" /></td>
                            <td><code>{{ $type->code }}</code></td>
                            <td class="text-slate-500">{{ $type->description }}</td>
                            <td class="text-right">{{ $type->members_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.list-panel>
</div>
@endsection
