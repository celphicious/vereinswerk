@extends('layouts.app')

@section('heading', 'Offene Posten')
@section('subheading', 'Unbezahlte Ausgangsrechnungen, Fälligkeiten und Mahnwesen')

@section('actions')
    <form method="POST" action="{{ route('openItems.preDueBatch') }}" class="inline" onsubmit="return confirm('Alle fälligen Vorab-Erinnerungen im eingestellten Zeitfenster jetzt versenden?');">
        @csrf
        <button type="submit" class="vw-btn vw-btn-primary !py-2 !text-sm">Vorfälligkeits-Erinnerungen senden</button>
    </form>
    <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('billing') }}">Zum Rechnungswesen</a>
@endsection

@section('content')
@php
    $sortLink = function (string $col, string $label) use ($sort, $dir, $filterOverdue, $filterMahnstufe, $filterYear, $q) {
        $nextDir = ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
        $params = array_filter([
            'sort' => $col,
            'dir' => $nextDir,
            'year' => ($filterYear ?? 'all') !== 'all' ? $filterYear : null,
            'overdue' => $filterOverdue,
            'mahnstufe' => $filterMahnstufe,
            'q' => $q,
        ], fn ($v) => $v !== null && $v !== '');
        $arrow = $sort === $col ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
        return '<a href="'.e(route('openItems', $params)).'" class="text-inherit no-underline hover:underline">'.e($label).$arrow.'</a>';
    };
@endphp

<div class="vw-form space-y-4" x-data="openItemsTable()">
    <x-form.section title="Übersicht" :collapsible="false">
        <div class="vw-detail-grid">
            <div class="vw-detail-row">
                <div class="vw-detail-label">Angezeigte Rechnungen</div>
                <div class="vw-detail-value">{{ $bills->count() }}</div>
            </div>
            <div class="vw-detail-row">
                <div class="vw-detail-label">Davon überfällig</div>
                <div class="vw-detail-value">{{ $countOverdue }}</div>
            </div>
            <div class="vw-detail-row">
                <div class="vw-detail-label">Offener Betrag (brutto)</div>
                <div class="vw-detail-value">{{ number_format($sumOffen, 2, ',', '.') }} €</div>
            </div>
        </div>
    </x-form.section>

    <x-form.section title="Filter & Batch" :collapsible="false">
        <form method="GET" action="{{ route('openItems') }}" class="mb-4 grid gap-3 md:grid-cols-5">
            <div>
                <label class="vw-label" for="year">Beitragsjahr</label>
                <select name="year" id="year" class="vw-input">
                    <option value="all" @selected(($filterYear ?? 'all') === 'all')>Alle offenen</option>
                    @foreach($availableYears as $year)
                        <option value="{{ $year }}" @selected(($filterYear ?? '') === (string) $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="vw-label" for="q">Suche</label>
                <input type="text" name="q" id="q" class="vw-input" value="{{ $q }}" placeholder="Rechnung, Firma, Kurzname…">
            </div>
            <div>
                <label class="vw-label" for="overdue">Fälligkeit</label>
                <select name="overdue" id="overdue" class="vw-input">
                    <option value="" @selected(($filterOverdue ?? '') === '')>Alle</option>
                    <option value="yes" @selected(($filterOverdue ?? '') === 'yes')>Nur überfällig</option>
                    <option value="no" @selected(($filterOverdue ?? '') === 'no')>Noch nicht fällig</option>
                </select>
            </div>
            <div>
                <label class="vw-label" for="mahnstufe">Mahnstufe</label>
                <select name="mahnstufe" id="mahnstufe" class="vw-input">
                    <option value="" @selected(($filterMahnstufe ?? '') === '')>Alle</option>
                    <option value="0" @selected(($filterMahnstufe ?? '') === '0')>Keine Mahnung</option>
                    <option value="1" @selected(($filterMahnstufe ?? '') === '1')>Erinnerung</option>
                    <option value="2" @selected(($filterMahnstufe ?? '') === '2')>1. Mahnung</option>
                    <option value="3" @selected(($filterMahnstufe ?? '') === '3')>2. Mahnung</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="vw-btn vw-btn-primary !py-2">Filtern</button>
                <a href="{{ route('openItems') }}" class="vw-btn vw-btn-ghost !py-2">Reset</a>
            </div>
        </form>

        <form method="POST" action="{{ route('openItems.batch') }}" id="batchForm" class="flex flex-wrap items-end gap-3">
            @csrf
            <template x-for="id in selected" :key="id">
                <input type="hidden" name="ids[]" :value="id">
            </template>
            <div>
                <label class="vw-label" for="batch_action">Batch-Aktion</label>
                <select name="action" id="batch_action" class="vw-input" x-model="action">
                    <option value="mark_paid">Als bezahlt markieren</option>
                    <option value="send_reminder">Mahnung senden</option>
                    <option value="send_pre_due">Vorfälligkeits-Erinnerung</option>
                </select>
            </div>
            <div x-show="action === 'send_reminder'">
                <label class="vw-label" for="batch_stufe">Stufe</label>
                <select name="stufe" id="batch_stufe" class="vw-input">
                    <option value="1">Erinnerung</option>
                    <option value="2">1. Mahnung</option>
                    <option value="3">2. Mahnung</option>
                </select>
            </div>
            <button type="submit" class="vw-btn vw-btn-primary !py-2" :disabled="selected.length === 0"
                    @click="if(selected.length===0){ $event.preventDefault(); return; } if(!confirm(selected.length + ' Rechnung(en) wirklich bearbeiten?')) $event.preventDefault();">
                Ausführen (<span x-text="selected.length"></span>)
            </button>
            <button type="button" class="vw-btn vw-btn-ghost !py-2" @click="selectAll()">Alle</button>
            <button type="button" class="vw-btn vw-btn-ghost !py-2" @click="selectNone()">Keine</button>
        </form>
    </x-form.section>

    <x-form.section title="Offene Rechnungen" :collapsible="false">
        <div class="vw-table-wrap overflow-x-auto">
            <table class="table table-bordered w-full">
                <thead>
                    <tr>
                        <th style="width:2.5rem">
                            <input type="checkbox" @change="toggleAll($event.target.checked)" :checked="allSelected" title="Alle auswählen">
                        </th>
                        <th>{!! $sortLink('rechnungszeichen', 'Rechnung') !!}</th>
                        <th>{!! $sortLink('member', 'Mitglied / Debitor') !!}</th>
                        <th>{!! $sortLink('faelligdatum', 'Fällig am') !!}</th>
                        <th>{!! $sortLink('tage', 'Tage überfällig') !!}</th>
                        <th>{!! $sortLink('betrag', 'Betrag (brutto)') !!}</th>
                        <th>{!! $sortLink('mahnstufe', 'Mahnstufe') !!}</th>
                        <th>Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bills as $bill)
                        <tr>
                            <td>
                                <input type="checkbox" value="{{ $bill->id }}"
                                       :checked="selected.includes({{ $bill->id }})"
                                       @change="toggle({{ $bill->id }}, $event.target.checked)">
                            </td>
                            <td>
                                <a href="{{ url('/editBill/'.$bill->id) }}">{{ $bill->rechnungszeichen }}</a>
                            </td>
                            <td>
                                @if(!empty($bill->payMember))
                                    {{ $bill->payMember->display_name }}
                                @else
                                    <span class="text-muted">unbekannt</span>
                                @endif
                            </td>
                            <td>{{ !empty($bill->faelligdatum) ? \Carbon\Carbon::parse($bill->faelligdatum)->format('d.m.Y') : '–' }}</td>
                            <td>
                                @if($bill->isOverdue())
                                    <span class="badge" style="background:#fee2e2;color:#b91c1c;">{{ $bill->daysOverdue() }} Tage</span>
                                @else
                                    <span class="text-muted">noch nicht fällig</span>
                                @endif
                            </td>
                            <td>{{ number_format($bill->bruttoBetrag(), 2, ',', '.') }} €</td>
                            <td>{{ \App\Bill::mahnstufeLabel($bill->mahnstufe) }}
                                @if(!empty($bill->letzte_mahnung_am))
                                    <br><span class="text-muted" style="font-size:0.8em;">zuletzt {{ \Carbon\Carbon::parse($bill->letzte_mahnung_am)->format('d.m.Y') }}</span>
                                @endif
                                @if(!empty($bill->vorab_erinnerung_am))
                                    <br><span class="text-muted" style="font-size:0.8em;">Vorab {{ \Carbon\Carbon::parse($bill->vorab_erinnerung_am)->format('d.m.Y') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if(empty($bill->vorab_erinnerung_am) && !$bill->isOverdue() && (int) ($bill->mahnstufe ?? 0) === 0)
                                        <form method="POST" action="{{ route('sendPreDueReminder', $bill->id) }}">
                                            @csrf
                                            <button type="submit" class="vw-btn vw-btn-ghost !py-1 !px-2 !text-xs" title="Vorfälligkeits-Erinnerung">
                                                <i class="fas fa-bell" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('sendReminder', $bill->id) }}" class="flex items-center gap-1">
                                        @csrf
                                        <select name="stufe" class="vw-input !w-auto !py-1 !text-xs">
                                            <option value="1" @selected($bill->suggestedMahnstufe() == 1)>Erinnerung</option>
                                            <option value="2" @selected($bill->suggestedMahnstufe() == 2)>1. Mahnung</option>
                                            <option value="3" @selected($bill->suggestedMahnstufe() >= 3)>2. Mahnung</option>
                                        </select>
                                        <button type="submit" class="vw-btn vw-btn-ghost !py-1 !px-2 !text-xs" title="Mahnung senden">
                                            <i class="fas fa-envelope" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('markBillPaid', $bill->id) }}">
                                        @csrf
                                        <input type="hidden" name="paid" value="1">
                                        <button type="submit" class="vw-btn vw-btn-primary !py-1 !px-2 !text-xs" title="Als bezahlt markieren">
                                            <i class="fas fa-check" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-sm text-slate-500">Keine offenen Rechnungen für diese Filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-form.section>
</div>
@endsection

@push('scripts')
<script>
function openItemsTable() {
    return {
        selected: [],
        action: 'mark_paid',
        allIds: @json($bills->pluck('id')->values()),
        get allSelected() {
            return this.allIds.length > 0 && this.selected.length === this.allIds.length;
        },
        toggle(id, on) {
            if (on) {
                if (!this.selected.includes(id)) this.selected.push(id);
            } else {
                this.selected = this.selected.filter(x => x !== id);
            }
        },
        toggleAll(on) {
            this.selected = on ? [...this.allIds] : [];
        },
        selectAll() { this.selected = [...this.allIds]; },
        selectNone() { this.selected = []; },
    };
}
</script>
@endpush
