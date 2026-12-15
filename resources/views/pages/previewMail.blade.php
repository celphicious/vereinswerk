@extends('layouts.app')

@section('heading', 'E-Mail überprüfen')
@section('subheading', 'Empfänger, Anhänge und Vorschau vor dem Versand')

@section('actions')
    <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('dispatch') }}">Zurück zum Editor</a>
@endsection

@push('headscript')
<script src="{{ asset('js/updateForm.js')}}"></script>
<script>
$(document).ready(function() {
    var pollTimer = null;

    function renderProgress(total, sent) {
        var pct = total > 0 ? Math.min(100, Math.round((sent / total) * 100)) : 0;
        $('#pBar').removeClass('bg-warning');
        $('#pBar').attr('aria-valuenow', pct).css('width', pct + '%');
        $('#workStatusText').html(sent + '/' + total + ' Mails versandt');
    }

    function lockUi(message) {
        $('#sendMailButton').addClass('opacity-50 pointer-events-none').attr('aria-disabled', 'true');
        if (message) {
            $('#lockNotice').text(message).show();
        }
    }

    function unlockUi() {
        $('#sendMailButton').removeClass('opacity-50 pointer-events-none').removeAttr('aria-disabled');
        $('#lockNotice').hide();
    }

    function stopPolling() {
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    function poll() {
        $.getJSON('{{ url('/mailStatus') }}', function(res) {
            if (res.active) {
                lockUi('Ein Mailversand läuft bereits (auch von anderen Nutzern gestartet) – bitte warten.');
                $('#pBarDiv').show();
                $('#workStatus').show();
                $('#finishCheck').hide();
                renderProgress(res.total, res.sent);

                if (!pollTimer) {
                    pollTimer = setInterval(poll, 2000);
                }
            } else {
                stopPolling();
                unlockUi();

                if (res.last && res.last.status === 'completed' && $('#pBarDiv').is(':visible') && !$('#finishCheck').is(':visible')) {
                    renderProgress(res.last.total, res.last.sent);
                    $('#workStatus').hide();
                    $('#finishCheck').show();
                    $('#finishCheckText').html('Fertig! ' + res.last.sent + ' von ' + res.last.total + ' Mails versandt' + (res.last.failed ? ' (' + res.last.failed + ' Fehler)' : '') + '.');
                    setTimeout(function() {
                        window.location.href = "/dispatch";
                    }, 2500);
                }
            }
        });
    }

    $('#pBarDiv').hide();
    $('#lockNotice').hide();

    // Direkt beim Laden prüfen – so zeigt die Seite auch nach einem Reload
    // den korrekten Stand und sperrt den Versand für alle Nutzer, solange ein Job läuft.
    poll();
    pollTimer = setInterval(poll, 2000);

    $("#sendMailButton").click(function(e) {
        e.preventDefault();
        if ($(this).hasClass('pointer-events-none')) {
            return;
        }

        var withBills = ($('#withBills').val() || '').trim() !== '';
        var requiresFinanceApproval = ($('#requiresFinanceApproval').val() || '') === '1';
        if (!requiresFinanceApproval) {
            $("#pBarDiv").slideDown("slow");
            $('#workStatus').show();
            $('#finishCheck').hide();
            lockUi('Mailversand wird gestartet …');
        } else {
            lockUi('Wird zur Finanzfreigabe eingereicht …');
        }

        $.ajax({
            type: "POST",
            url: "/sendMail",
            data: {
                _token: "{{ csrf_token() }}",
                billperiod: $('#billperiod').val(),
                rawText: $('#rawText').val(),
                subject: $('#subject').val()
            },
            beforeSend: function (request) {
                request.setRequestHeader('X-CSRF-TOKEN', "{{ csrf_token() }}");
                request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            },
            success: function(response) {
                if (response.success === 'awaiting_approval') {
                    unlockUi();
                    $('#pBarDiv').hide();
                    window.location.href = response.redirect || ('/showMail/' + response.mailLogId);
                    return;
                }
                if (!pollTimer) {
                    pollTimer = setInterval(poll, 2000);
                }
                poll();
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Mailversand konnte nicht gestartet werden.';
                unlockUi();
                $('#pBarDiv').hide();
                alert(msg);
            }
        });
    });

    $("#myInput").on("keyup", function() {
        var value = $(this).val().toLowerCase();
        $("#myTable tr").filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });
});
</script>
@endpush

@section('content')
<form class="form-horizontal vw-form space-y-4">
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="space-y-4">
            <x-form.section title="Versandoptionen" :collapsible="false">
                <ul class="space-y-2 text-sm text-slate-700">
                    <li>Diese Mail geht an alle Hauptkontakte der Unternehmen.</li>
                    @if($request->has('withMailcontacts'))
                        <li>Auch alle einfachen Mailempfänger der Unternehmen erhalten diese Mail.</li>
                    @endif
                    @if($request->has('withBills'))
                        <li>Beitragsrechnungen für das Jahr {{ $request->billperiod }} werden angehängt. Falls ein Rechnungsempfänger hinterlegt ist, geht die Mail an diesen statt an den Hauptkontakt.</li>
                        <li>Mitglieder nicht beitragspflichtiger Mitgliedsarten (z. B. Ehren- oder Kooperationsmitglieder) werden beim Rechnungsversand nicht angeschrieben (kein Beitrag).</li>
                    @endif
                    @if($request->boolean('withSelfServiceLink'))
                        <li>Jeder Empfänger erhält einen persönlichen, zeitlich begrenzten Selbstauskunfts-Link.</li>
                    @endif
                    @if($request->boolean('filter_exclude_newsletter_opt_out') && !$request->has('withBills'))
                        <li>Mitglieder mit Newsletter-Abmeldung sind ausgeschlossen.</li>
                    @endif
                </ul>
            </x-form.section>

            <x-form.section title="Anhänge">
                <ul class="space-y-2 text-sm text-slate-700">
                    @foreach($files as $file)
                        <li><i class="far fa-file text-vw-deep"></i> {{ $file }} <span class="text-slate-500">(für jeden gleich)</span></li>
                    @endforeach
                    @foreach(($attachedDocs ?? []) as $docLabel)
                        <li><i class="far fa-file-alt text-vw-deep"></i> {{ $docLabel }} <span class="text-slate-500">(Bibliothek)</span></li>
                    @endforeach
                    @if($request->has('withBills'))
                        <li>
                            <i class="fas fa-file-invoice text-vw-deep"></i> Beitragsrechnung {{ $request->get('billperiod') }} <span class="text-slate-500">(individuell)</span>
                            @if(count($missingBills)==0)
                                <p class="mt-2 text-green-700"><i class="fas fa-check"></i> Beitragsrechnungen für alle gewählten Mitglieder vorhanden.</p>
                            @else
                                <p class="mt-2 text-red-700"><i class="fas fa-exclamation-triangle"></i> Es fehlen Beitragsrechnungen von:</p>
                                <ul class="mt-1 list-disc pl-5">
                                    @foreach($missingBills as $missedMember)
                                        <li>{{ $missedMember->display_name }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endif
                </ul>
            </x-form.section>

            @if(!empty($wrongMails))
                <x-form.section title="Problematische Mailadressen">
                    <ul class="space-y-3 text-sm text-slate-700">
                        @foreach($wrongMails as $wrong)
                            @php
                                $person = is_array($wrong) ? ($wrong['person'] ?? null) : $wrong;
                                $reason = is_array($wrong) ? ($wrong['reason'] ?? 'Unbekannt') : 'Prüfung fehlgeschlagen';
                            @endphp
                            @if($person)
                                <li class="rounded-lg border border-red-100 bg-red-50/60 px-3 py-2">
                                    <div class="font-medium text-slate-800">
                                        <i class="fas fa-at text-red-600"></i>
                                        {{ $person->vorname }} {{ $person->nachname }}
                                        <span class="font-normal text-slate-600">({{ $person->email }})</span>
                                    </div>
                                    <div class="mt-1 text-xs text-red-800">Fehler: {{ $reason }}</div>
                                    <div class="mt-1">
                                        <a class="text-sm text-vw-deep underline" href="{{ url('/editPerson/'.$person->id) }}" target="_blank" rel="noopener">
                                            Kontaktperson bearbeiten
                                        </a>
                                    </div>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                    <p class="mt-3 text-sm text-slate-600">Syntax und DNS (MX/A) werden geprüft. Bei DNS-Fehlern kann die Domain lokal nicht auflösbar sein – Adresse trotzdem prüfen und ggf. korrigieren.</p>
                </x-form.section>
            @endif
        </div>

        <x-form.section title="Empfängerliste" :collapsible="false">
            <div class="mb-4 grid grid-cols-2 gap-2 text-sm text-slate-600 sm:grid-cols-4">
                <div class="rounded-lg bg-slate-50 px-3 py-2"><span class="block font-semibold text-vw-ink">{{ count($receivers) }}</span> gesamt</div>
                <div class="rounded-lg bg-slate-50 px-3 py-2"><span class="block font-semibold text-vw-ink">{{ $maincount }}</span> Hauptkontakte</div>
                <div class="rounded-lg bg-slate-50 px-3 py-2"><span class="block font-semibold text-vw-ink">{{ $billcount }}</span> Rechnungskontakte</div>
                <div class="rounded-lg bg-slate-50 px-3 py-2"><span class="block font-semibold text-vw-ink">{{ $mailcount + $personalcount }}</span> weitere</div>
            </div>
            <p class="mb-2 text-xs text-slate-500">{{ $personalcount }} persönliche Mitglieder · {{ $mailcount }} einfache Mailempfänger</p>
            <input class="vw-input mb-3" id="myInput" type="text" placeholder="Empfänger suchen…">
            <div class="vw-table-wrap max-h-[28rem] overflow-auto">
                <table class="table table-bordered w-full">
                    <thead>
                        <tr>
                            <th class="w-14 text-center">Typ</th>
                            <th>Name</th>
                            <th>Firma</th>
                            @if($request->has('withBills'))
                                <th>Rechnung</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody id="myTable">
                        @foreach ($receivers as $receiver)
                            <tr>
                                <td class="text-center">
                                    <span title="@switch($receiver->type)
                                        @case('a') Mailempfänger @break
                                        @case('b') Rechnungsempfänger @break
                                        @case('c') Regulator @break
                                        @case('d') Debitor @break
                                        @case('e') Hauptkontakt @break
                                    @endswitch">
                                        @switch($receiver->type)
                                            @case('a') <i class="far fa-envelope"></i> @break
                                            @case('b') <i class="fas fa-file-invoice"></i> @break
                                            @case('c') <i class="fas fa-euro-sign"></i> @break
                                            @case('d') DB @break
                                            @case('e') <i class="fas fa-user"></i> @break
                                            @case('f') <i class="fas fa-home"></i> @break
                                        @endswitch
                                    </span>
                                </td>
                                <td><span title="{{ $receiver->email }}">{{ $receiver->anrede }} {{ $receiver->titel }} {{ $receiver->vorname }} {{ $receiver->nachname }}</span></td>
                                <td><span title="{{ $receiver->member->display_name }}">@if($receiver->type == 'e') - @else {{ $receiver->member->kurzname }} @endif</span></td>
                                @if($request->has('withBills'))
                                    @php
                                        $memberId = (int) ($receiver->member->id ?? 0);
                                        $bill = $billsByMemberId[$memberId] ?? null;
                                    @endphp
                                    <td>
                                        @if($bill)
                                            <a href="{{ url('/editBill/'.$bill->id) }}" target="_blank" rel="noopener">{{ $bill->rechnungszeichen }}</a>
                                        @else
                                            <span class="text-slate-400">–</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-form.section>
    </div>

    <input type="hidden" name="billperiod" id="billperiod" value="{{ $request->get('billperiod') }}">
    <input type="hidden" name="rawText" id="rawText" value="{{ htmlentities($rawBodyTemplate ?? $request->get('mailtexteditor')) }}">
    <input type="hidden" name="subject" id="subject" value="{{ $rawSubjectTemplate ?? $request->get('mailsubject') }}">
    <input type="hidden" name="withBills" id="withBills" value="@if($request->has('withBills')) yes @endif">
    <input type="hidden" name="withSelfServiceLink" id="withSelfServiceLink" value="@if($request->boolean('withSelfServiceLink')) yes @endif">
    <input type="hidden" id="requiresFinanceApproval" value="{{ !empty($requiresFinanceApproval) ? '1' : '0' }}">

    <x-form.section title="Vorschau" :collapsible="false">
        <p class="mb-1 text-sm"><span class="font-semibold text-vw-ink">Betreff:</span> {{ $previewSubject ?? $request->get('mailsubject') }}</p>
        @if(!empty($receivers) && count($receivers) > 0)
            <p class="mb-3 text-xs text-slate-500">
                Beispielhaft personalisiert für den ersten Empfänger
                ({{ trim(($receivers[0]->vorname ?? '').' '.($receivers[0]->nachname ?? '')) ?: ($receivers[0]->email ?? '') }}).
                Beim Versand erhält jede Person eine eigene Mail mit ihren Daten.
            </p>
        @endif
        <div class="overflow-hidden rounded-xl border border-vw-line bg-white p-4">
            {!! $mailpreview !!}
        </div>
    </x-form.section>

    @if(count($missingBills)!=0)
        <div class="vw-toast vw-toast-error" role="alert">
            <p class="text-sm"><i class="fas fa-exclamation-triangle"></i> Es fehlen Beitragsrechnungen – bitte zuerst unter Rechnungswesen erstellen.</p>
        </div>
    @endif
    @if(!empty($wrongMails))
        <div class="vw-toast vw-toast-error" role="alert">
            <p class="text-sm"><i class="fas fa-exclamation-triangle"></i> Es sind Fehler in Mailadressen vorhanden – bitte zuerst korrigieren.</p>
        </div>
    @endif

    <p id="lockNotice" class="mb-2 text-sm font-medium text-amber-700"></p>
    <div class="rounded-xl border border-vw-line bg-slate-50/70 p-5" id="pBarDiv">
        <div class="progress" style="height: 12px; border-radius: 999px; overflow: hidden;">
            <div id="pBar" class="bg-warning progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
        <div id="finishCheck" class="mt-4 text-center" style="display:none;"><i class="far fa-check-circle fa-3x text-vw-deep"></i><div id="finishCheckText" class="mt-2 text-sm text-slate-600"></div></div>
        <div id="workStatus" class="mt-4 text-center" style="visibility: visible;"><i class="fas fa-cog fa-spin fa-3x text-vw-deep"></i><div id="workStatusText" class="mt-2 text-sm text-slate-600">initialisiere Mailversand ...</div></div>
    </div>

    @php
        $sendButtonLabel = !empty($requiresFinanceApproval) ? 'Zur Finanzfreigabe einreichen' : 'Mail senden';
    @endphp
    <x-form.actions>
        @if(count($missingBills)!=0 || !empty($wrongMails))
            <a href="#" class="vw-btn vw-btn-primary opacity-50 pointer-events-none" aria-disabled="true">{{ $sendButtonLabel }}</a>
        @else
            <a href="#" style="cursor:pointer" id="sendMailButton" class="vw-btn vw-btn-primary">{{ $sendButtonLabel }}</a>
        @endif
        <a class="vw-btn vw-btn-ghost" href="{{ route('dispatch') }}">Abbrechen</a>
    </x-form.actions>
</form>
@endsection
