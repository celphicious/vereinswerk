@extends('layouts.app')

@section('heading', 'Zahlungsabgleich')
@section('subheading', 'Kontoauszug importieren und mit offenen Rechnungen abgleichen')

@section('actions')
    <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('openItems') }}">Offene Posten</a>
@endsection

@section('content')
<div class="vw-form space-y-4">
    <x-form.section
        title="Kontoauszug importieren"
        description="CSV (Semikolon), CAMT.053 XML oder PDF-Kontoauszug (textbasiert, keine Scans). Exakte Treffer (Betrag ±0,01 € und Rechnungszeichen im Verwendungszweck) werden automatisch als bezahlt markiert."
        :collapsible="false"
    >
        <form method="POST" action="{{ route('paymentMatch.import') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label class="vw-label" for="statement">Datei</label>
                <input id="statement" name="statement" type="file" accept=".csv,.txt,.xml,.pdf" class="vw-input" required>
            </div>
            <button type="submit" class="vw-btn vw-btn-primary">Importieren &amp; abgleichen</button>
        </form>
    </x-form.section>

    <x-form.section title="Zur Prüfung" :collapsible="false">
        <div class="vw-table-wrap overflow-x-auto">
            <table class="table table-bordered w-full">
                <thead>
                    <tr>
                        <th>Datum</th>
                        <th>Betrag</th>
                        <th>Verwendungszweck / Gegenpartei</th>
                        <th>Vorschlag</th>
                        <th>Aktion</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pending as $tx)
                        <tr>
                            <td>{{ optional($tx->booking_date)->format('d.m.Y') ?? '–' }}</td>
                            <td>{{ number_format((float) $tx->amount, 2, ',', '.') }} {{ $tx->currency }}</td>
                            <td>
                                <div class="text-sm">{{ \Illuminate\Support\Str::limit($tx->purpose, 120) ?: '–' }}</div>
                                @if($tx->counterpart_name)
                                    <div class="text-xs text-slate-500">{{ $tx->counterpart_name }}</div>
                                @endif
                                <div class="text-xs text-slate-400">{{ strtoupper($tx->source_format) }} · {{ \App\BankTransaction::statusLabel($tx->status) }}</div>
                            </td>
                            <td>
                                @if($tx->bill)
                                    <a href="{{ url('/editBill/'.$tx->bill->id) }}">{{ $tx->bill->rechnungszeichen }}</a>
                                    <div class="text-xs text-slate-500">
                                        {{ number_format($tx->bill->bruttoBetrag(), 2, ',', '.') }} €
                                        @if($tx->match_confidence === 'suggested') · Vorschlag @endif
                                    </div>
                                @else
                                    <span class="text-muted text-sm">kein Treffer</span>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('paymentMatch.confirm', $tx->id) }}" class="flex flex-wrap items-center gap-2 mb-2">
                                    @csrf
                                    <select name="bill_id" class="vw-input !w-auto !py-1 !text-xs" required>
                                        <option value="">Rechnung wählen…</option>
                                        @foreach($openBills as $bill)
                                            <option value="{{ $bill->id }}" @selected($tx->bill_id == $bill->id)>
                                                {{ $bill->rechnungszeichen }}
                                                ({{ number_format($bill->bruttoBetrag(), 2, ',', '.') }} €
                                                @if($bill->payMember)
                                                    – {{ $bill->payMember->display_name }}
                                                @endif)
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="vw-btn vw-btn-primary !py-1 !px-2 !text-xs">Zuordnen</button>
                                </form>
                                <form method="POST" action="{{ route('paymentMatch.ignore', $tx->id) }}">
                                    @csrf
                                    <button type="submit" class="vw-btn vw-btn-ghost !py-1 !px-2 !text-xs">Ignorieren</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-sm text-slate-500">Keine Umsätze zur Prüfung – alles abgeglichen oder noch kein Import.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-form.section>

    <x-form.section title="Zuletzt automatisch / manuell zugeordnet">
        <div class="vw-table-wrap overflow-x-auto">
            <table class="table table-bordered w-full">
                <thead>
                    <tr>
                        <th>Datum</th>
                        <th>Betrag</th>
                        <th>Rechnung</th>
                        <th>Zugeordnet am</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentMatched as $tx)
                        <tr>
                            <td>{{ optional($tx->booking_date)->format('d.m.Y') ?? '–' }}</td>
                            <td>{{ number_format((float) $tx->amount, 2, ',', '.') }} {{ $tx->currency }}</td>
                            <td>
                                @if($tx->bill)
                                    <a href="{{ url('/editBill/'.$tx->bill->id) }}">{{ $tx->bill->rechnungszeichen }}</a>
                                @else
                                    –
                                @endif
                            </td>
                            <td>{{ optional($tx->matched_at)->format('d.m.Y H:i') ?? '–' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-sm text-slate-500">Noch keine Zuordnungen.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-form.section>
</div>
@endsection
