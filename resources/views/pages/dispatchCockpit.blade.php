@extends('layouts.app')

@section('heading', 'Versand-Cockpit')
@section('subheading', 'Rechnungsversand-Status und offene Nacharbeit')

@section('actions')
    <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('dispatch') }}">Mailversand</a>
    <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('openItems') }}">Offene Posten</a>
@endsection

@section('content')
<div class="vw-form space-y-4">
    <x-form.section title="Jahr wählen" :collapsible="false">
        <form method="GET" action="{{ route('dispatchCockpit') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="vw-label" for="year">Beitragsjahr</label>
                <select id="year" name="year" class="vw-input !w-auto" onchange="this.form.submit()">
                    @foreach($years as $y)
                        <option value="{{ $y }}" @selected($year == $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
        </form>
        <div class="vw-detail-grid mt-4">
            <div class="vw-detail-row">
                <div class="vw-detail-label">Rechnungen gesamt</div>
                <div class="vw-detail-value">{{ $bills->count() }}</div>
            </div>
            <div class="vw-detail-row">
                <div class="vw-detail-label">Noch nicht finalisiert</div>
                <div class="vw-detail-value">{{ $notFinal->count() }}</div>
            </div>
            <div class="vw-detail-row">
                <div class="vw-detail-label">Noch nicht per Mail versendet</div>
                <div class="vw-detail-value">{{ $notSent->count() }}</div>
            </div>
            <div class="vw-detail-row">
                <div class="vw-detail-label">Versendet, noch unbezahlt</div>
                <div class="vw-detail-value">{{ $sentUnpaid->count() }}</div>
            </div>
            <div class="vw-detail-row">
                <div class="vw-detail-label">Bezahlt</div>
                <div class="vw-detail-value">{{ $paid->count() }}</div>
            </div>
        </div>
    </x-form.section>

    <x-form.section title="Zur Finanzfreigabe" description="Rechnungsversände, die auf Prüfung und Freigabe durch den Finanzwart warten.">
        <div class="vw-table-wrap overflow-x-auto">
            <table class="table table-bordered w-full">
                <thead>
                    <tr>
                        <th>Eingereicht</th>
                        <th>Betreff</th>
                        <th>Jahr</th>
                        <th>Empfänger</th>
                        <th>Von</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pendingFinanceApprovals as $mail)
                        <tr>
                            <td>{{ optional($mail->submitted_at ?? $mail->created_at)->format('d.m.Y H:i') }}</td>
                            <td>{{ $mail->betreff }}</td>
                            <td>{{ $mail->billperiod ?: '–' }}</td>
                            <td>{{ $mail->rec_persons_count }}</td>
                            <td>{{ optional($mail->authorUser)->name ?? '–' }}</td>
                            <td><a href="{{ route('showMail', $mail->id) }}">Prüfen</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-sm text-slate-500">Keine offenen Freigaben.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-form.section>

    <x-form.section title="Noch nicht versendet" description="Rechnungen ohne Eintrag im Mail-Log – Kandidaten für den nächsten Versand.">
        <div class="vw-table-wrap overflow-x-auto">
            <table class="table table-bordered w-full">
                <thead>
                    <tr>
                        <th>Rechnung</th>
                        <th>Mitglied</th>
                        <th>Final</th>
                        <th>Betrag</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($notSent as $bill)
                        <tr>
                            <td>{{ $bill->rechnungszeichen }}</td>
                            <td>
                                @if($bill->payMember)
                                    {{ $bill->payMember->display_name }}
                                @endif
                            </td>
                            <td>{{ (int)$bill->final === 1 ? 'ja' : 'nein' }}</td>
                            <td>{{ number_format($bill->bruttoBetrag(), 2, ',', '.') }} €</td>
                            <td><a href="{{ url('/editBill/'.$bill->id) }}">Öffnen</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-sm text-slate-500">Alle Rechnungen dieses Jahres wurden mindestens einmal versendet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($notSent->isNotEmpty())
            <p class="mt-3 text-sm"><a class="vw-btn vw-btn-primary !py-2 !text-sm" href="{{ route('dispatch') }}">Zum Mailversand</a></p>
        @endif
    </x-form.section>

    <x-form.section title="Versendet, noch offen" description="Follow-up-Kandidaten – Rechnung ging raus, Zahlung fehlt.">
        <div class="vw-table-wrap overflow-x-auto">
            <table class="table table-bordered w-full">
                <thead>
                    <tr>
                        <th>Rechnung</th>
                        <th>Mitglied</th>
                        <th>Letzter Versand</th>
                        <th>Betrag</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sentUnpaid as $bill)
                        <tr>
                            <td>{{ $bill->rechnungszeichen }}</td>
                            <td>
                                @if($bill->payMember)
                                    {{ $bill->payMember->display_name }}
                                @endif
                            </td>
                            <td>{{ optional($bill->mails->sortByDesc('created_at')->first())->created_at?->format('d.m.Y H:i') ?? '–' }}</td>
                            <td>{{ number_format($bill->bruttoBetrag(), 2, ',', '.') }} €</td>
                            <td>
                                <a href="{{ url('/editBill/'.$bill->id) }}">Rechnung</a>
                                ·
                                <a href="{{ route('openItems') }}">Offene Posten</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-sm text-slate-500">Keine offenen Nachfass-Fälle.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-form.section>

    <x-form.section title="Letzte Serienmails">
        <div class="vw-table-wrap overflow-x-auto">
            <table class="table table-bordered w-full">
                <thead>
                    <tr>
                        <th>Datum</th>
                        <th>Betreff</th>
                        <th>Empfänger</th>
                        <th>Rechnungen</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentMails as $mail)
                        <tr>
                            <td>{{ $mail->created_at?->format('d.m.Y H:i') }}</td>
                            <td>{{ $mail->betreff }}</td>
                            <td>{{ $mail->rec_persons_count }}</td>
                            <td>{{ $mail->bills_count }}</td>
                            <td><a href="{{ route('showMail', $mail->id) }}">Ansehen</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-sm text-slate-500">Noch keine Mails im Log.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-form.section>
</div>
@endsection
