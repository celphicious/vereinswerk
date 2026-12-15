@extends('layouts.app')

@section('heading', 'Mitglied bearbeiten')
@section('subheading', 'Stammdaten aktualisieren')

@section('actions')
    <a href="{{ route('members') }}" class="vw-btn vw-btn-ghost !py-2 !text-sm">Zur Liste</a>
@endsection

@push('headstyle')
@endpush
@push('headscript')
<script type="text/javascript" src="/js/bootstrap-datepicker.de.js" charset="UTF-8"></script>
<script>
    $(document).ready(function() {
        var date = new Date();
        var today = new Date(date.getFullYear(), date.getMonth(), date.getDate());

        $('#datepickerEintritt').datepicker({
            format: 'dd.mm.yyyy',
            language: 'de',
            templates: {
                leftArrow: '<i class="fa fa-long-arrow-left"></i>',
                rightArrow: '<i class="fa fa-long-arrow-right"></i>'
            },
            todayHighlight: true,
            autoclose: true
        });

        $('#datepickerAustritt').datepicker({
            format: 'dd.mm.yyyy',
            language: 'de',
            templates: {
                leftArrow: '<i class="fa fa-long-arrow-left"></i>',
                rightArrow: '<i class="fa fa-long-arrow-right"></i>'
            },
            todayHighlight: true,
            autoclose: true
        });

        updateMemberStatus();

        $("#status").change(function() {
            updateMemberStatus();
        });

        $('#datepickerEintritt').datepicker('setDate', '{{ date('d-m-Y', strtotime($data->eintritt)) }}');
        @if($data->status == 'a' || $data->status == 'b' || $data->status == 'c' )
            $('#datepickerAustritt').datepicker('setDate', '{{ date('d-m-Y', strtotime($data->kuendigung)) }}');
        @else
            $('#datepickerAustritt').datepicker('setDate', new Date());
        @endif
    });

    function approveToggle(){
        if($('#approved_toggle').prop('checked') == true){
            $('#approve_set').val("1");
        }else{
            $('#approve_set').val("0");
        }
    }

    function updateMemberStatus(){
        if($("#status").val() == 'a' || $("#status").val() == 'b' || $("#status").val() == 'c' ){
            $("#austrittDiv").show();
            $("#austrittChange").val("true");
            if($("#status").val() == 'a'){
                $("#austrittHintDiv").show();
                $('#datepickerAustritt').datepicker('setDate', new Date(new Date().getFullYear(), 11, 31));
            }else{
                $("#austrittHintDiv").hide();
                @if($data->status == 'a' || $data->status == 'b' || $data->status == 'c' )
                    $('#datepickerAustritt').datepicker('setDate', '{{ date('d-m-Y', strtotime($data->kuendigung)) }}');
                @else
                    $('#datepickerAustritt').datepicker('setDate', new Date());
                @endif
            }
        }else{
            $("#austrittDiv").hide();
            $("#austrittHintDiv").hide();
            $("#austrittChange").val("false");
            @if($data->status == 'a' || $data->status == 'b' || $data->status == 'c' )
                $('#datepickerAustritt').datepicker('setDate', '{{ date('d-m-Y', strtotime($data->kuendigung)) }}');
            @else
                $('#datepickerAustritt').datepicker('setDate', new Date());
            @endif
        }
    }
</script>
@endpush

@section('content')
@php $pp = $mainPerson; @endphp
<form class="form-horizontal vw-form" method="POST" action="{{ action([\App\Http\Controllers\MemberController::class, 'doEdit'],['id'=>$data->id]) }}">
    @csrf
    <input type="hidden" id="user_id" name="user_id" value="{{ $data->id }}">
    <input id="austrittChange" name="austrittChange" type="hidden">

    @unless($isPerson)
        <div class="vw-toast vw-toast-warning" role="status">
            <p class="text-sm leading-relaxed text-slate-700">
                Eine Umfirmierung (Änderung von Firmenname oder Kurzname) finalisiert alle bereits vorhandenen Rechnungen dieses Mitglieds; Bearbeitung ist dann nicht mehr möglich.
            </p>
        </div>
    @endunless

    <x-form.section title="Stammdaten" tip="Firmenname und Kurzname wirken sich auf Rechnungen aus.">
        @unless($isPerson)
            <div class="form-group">
                <label class="col-md-4 control-label" for="firma">Name der Organisation</label>
                <div class="col-md-5">
                    <input id="firma" name="firma" type="text" class="form-control input-md" value="{{ $data->firma }}">
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-4 control-label" for="kurzname">Kurzname</label>
                <div class="col-md-4">
                    <input id="kurzname" name="kurzname" type="text" placeholder="optional" class="form-control input-md" value="{{ $data->kurzname }}">
                </div>
            </div>
        @endunless

        @if($isPerson)
            <div class="form-group">
                <label class="col-sm-3 control-label" for="anrede">Anrede</label>
                <div class="col-sm-3">
                    <select id="anrede" name="anrede" class="form-control" required="required">
                        <option value="Herr" @if(($pp->anrede ?? '')=="Herr") selected @endif>Herr</option>
                        <option value="Frau" @if(($pp->anrede ?? '')=="Frau") selected @endif>Frau</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-4 control-label" for="ptitel">Titel</label>
                <div class="col-md-5">
                    <input id="titel" name="titel" type="text" placeholder="optional" class="form-control input-md" value="{{ $pp->titel ?? '' }}">
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-4 control-label" for="vorname">Vorname</label>
                <div class="col-md-5">
                    <input id="vorname" name="vorname" type="text" class="form-control input-md" required="required" value="{{ $pp->vorname ?? '' }}">
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-4 control-label" for="nachname">Nachname</label>
                <div class="col-md-5">
                    <input id="nachname" name="nachname" type="text" class="form-control input-md" required="required" value="{{ $pp->nachname ?? '' }}">
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-4 control-label" for="funktion">Beruf</label>
                <div class="col-md-5">
                    <input id="funktion" name="funktion" type="text" placeholder="optional" class="form-control input-md" value="{{ $pp->funktion ?? '' }}">
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-4 control-label" for="geburtsdatum">Geburtsdatum</label>
                <div class="col-md-4">
                    <input id="geburtsdatum" name="geburtsdatum" type="date" class="form-control input-md" value="{{ old('geburtsdatum', optional($pp?->geburtsdatum)->format('Y-m-d')) }}">
                </div>
            </div>
        @endif
    </x-form.section>

    <x-form.section title="Adresse & Kontakt">
        <div class="form-group">
            <label class="col-md-4 control-label" for="strasse">Strasse</label>
            <div class="col-md-5">
                <input id="strasse" name="strasse" type="text" class="form-control input-md" value="{{ $data->strasse }}">
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label" for="plz">Postleitzahl</label>
            <div class="col-md-2">
                <input id="plz" name="plz" type="text" class="form-control input-md" value="{{ $data->plz }}">
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label" for="ort">Ort</label>
            <div class="col-md-4">
                <input id="ort" name="ort" type="text" class="form-control input-md" value="{{ $data->ort }}">
            </div>
        </div>

        @if(!$isPerson && !$data->isKreditor())
            <div class="form-group">
                <label class="col-md-4 control-label" for="webseite">Webseite</label>
                <div class="col-md-4">
                    <input id="webseite" name="webseite" type="text" placeholder="optional" class="form-control input-md" value="{{ $data->webseite }}">
                </div>
            </div>
        @endif

        @if($isPerson)
            <div class="form-group">
                <label class="col-md-4 control-label" for="tel">Telefon</label>
                <div class="col-md-4">
                    <input id="tel" name="tel" type="text" placeholder="optional" class="form-control input-md" value="{{ $pp->tel ?? '' }}">
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-4 control-label" for="mobil">Mobil</label>
                <div class="col-md-4">
                    <input id="mobil" name="mobil" type="text" placeholder="optional" class="form-control input-md" value="{{ $pp->mobil ?? '' }}">
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-4 control-label" for="email">Email</label>
                <div class="col-md-4">
                    <input id="email" name="email" type="email" class="form-control input-md" required="required" value="{{ $pp->email ?? '' }}">
                </div>
            </div>
        @endif
    </x-form.section>

    <x-form.section title="Nummern & Bankdaten" :open="true">
        <div class="form-group">
            <label class="col-md-4 control-label" for="mitgliedsnummer">interne @if($data->isDebitor()) Debitornummer @elseif($data->isKreditor()) Kreditornummer @else Mitgliedsnummer @endif</label>
            <div class="col-md-4">
                <input id="mitgliedsnummer" name="mitgliedsnummer" type="text" class="form-control input-md" value="{{ $data->mitgliedsnummer }}">
            </div>
        </div>
        @unless($isPerson)
        <div class="form-group">
            <label class="col-md-4 control-label" for="hrnummer">Registernummer</label>
            <div class="col-md-4">
                <input id="hrnummer" name="hrnummer" type="text" placeholder="optional" class="form-control input-md" value="{{ $data->hrnummer }}">
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label" for="ustidnr">UstIDNr</label>
            <div class="col-md-4">
                <input id="ustidnr" name="ustidnr" type="text" placeholder="optional" class="form-control input-md" value="{{ $data->ustidnr }}">
            </div>
        </div>
        @endunless
        <div class="form-group">
            <label class="col-md-4 control-label" for="bank">Bank</label>
            <div class="col-md-4">
                <input id="bank" name="bank" type="text" class="form-control input-md" value="{{ $data->bank }}">
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label" for="iban">IBAN</label>
            <div class="col-md-4">
                <input id="iban" name="iban" type="text" class="form-control input-md" value="{{ $data->iban }}">
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label" for="bic">BIC</label>
            <div class="col-md-4">
                <input id="bic" name="bic" type="text" class="form-control input-md" value="{{ $data->bic }}">
            </div>
        </div>
    </x-form.section>

    @if(\App\Support\SepaIbanSettings::checksEnabled())
    <x-form.section id="sepa" title="SEPA-Mandate" tip="Dokumentation und Status – kein Lastschrifteinzug (PAIN.008) in dieser Welle.">
        @if(($sepaMandates ?? collect())->isEmpty())
            <p class="mb-3 text-sm text-slate-500">Noch kein Mandat erfasst.</p>
        @else
            <div class="vw-table-wrap mb-4 overflow-x-auto">
                <table class="table table-bordered w-full text-sm">
                    <thead>
                        <tr>
                            <th>Referenz</th>
                            <th>IBAN</th>
                            <th>Unterschrieben</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sepaMandates as $m)
                            <tr>
                                <td>{{ $m->mandate_reference ?: '–' }}</td>
                                <td>{{ $m->iban ?: '–' }}</td>
                                <td>{{ $m->signed_on ? $m->signed_on->format('d.m.Y') : '–' }}
                                    @if($m->signed_name)
                                        <br><span class="text-xs text-slate-500">{{ $m->signed_name }}</span>
                                    @endif
                                    @if($m->source === 'self_service')
                                        <br><span class="text-xs text-slate-500">Portal + OTP</span>
                                    @endif
                                </td>
                                <td>{{ \App\SepaMandate::statusLabel($m->status) }}</td>
                                <td class="space-y-2">
                                    <form method="POST" action="{{ route('sepaMandates.update', $m->id) }}" class="space-y-2">
                                        @csrf
                                        <input type="hidden" name="mandate_reference" value="{{ $m->mandate_reference }}">
                                        <input type="hidden" name="iban" value="{{ $m->iban }}">
                                        <input type="hidden" name="bic" value="{{ $m->bic }}">
                                        <input type="hidden" name="account_holder" value="{{ $m->account_holder }}">
                                        <input type="hidden" name="signed_on" value="{{ optional($m->signed_on)->format('Y-m-d') }}">
                                        <input type="hidden" name="valid_from" value="{{ optional($m->valid_from)->format('Y-m-d') }}">
                                        <input type="hidden" name="valid_until" value="{{ optional($m->valid_until)->format('Y-m-d') }}">
                                        <input type="hidden" name="notes" value="{{ $m->notes }}">
                                        <select name="status" class="vw-input !py-1 !text-xs" onchange="this.form.submit()">
                                            @foreach($sepaStatuses as $key => $label)
                                                <option value="{{ $key }}" @selected($m->status === $key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                    <form method="POST" action="{{ route('sepaMandates.destroy', $m->id) }}" onsubmit="return confirm('Mandat wirklich löschen?');">
                                        @csrf
                                        <button type="submit" class="vw-btn vw-btn-ghost !py-1 !px-2 !text-xs">Löschen</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <form method="POST" action="{{ route('sepaMandates.store', $data->id) }}" class="grid gap-3 md:grid-cols-2">
            @csrf
            <div>
                <label class="vw-label" for="sepa_ref">Mandatsreferenz (leer = automatisch)</label>
                <input id="sepa_ref" name="mandate_reference" type="text" class="vw-input" placeholder="automatisch SEPA-…">
            </div>
            <div>
                <label class="vw-label" for="sepa_status">Status</label>
                <select id="sepa_status" name="status" class="vw-input" required>
                    @foreach($sepaStatuses as $key => $label)
                        <option value="{{ $key }}" @selected($key === 'pending')>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="vw-label" for="sepa_iban">IBAN</label>
                <input id="sepa_iban" name="iban" type="text" class="vw-input" value="{{ $data->iban }}">
            </div>
            <div>
                <label class="vw-label" for="sepa_bic">BIC</label>
                <input id="sepa_bic" name="bic" type="text" class="vw-input" value="{{ $data->bic }}">
            </div>
            <div>
                <label class="vw-label" for="sepa_holder">Kontoinhaber</label>
                <input id="sepa_holder" name="account_holder" type="text" class="vw-input" value="{{ $data->display_name }}">
            </div>
            <div>
                <label class="vw-label" for="sepa_signed">Unterschrieben am</label>
                <input id="sepa_signed" name="signed_on" type="date" class="vw-input">
            </div>
            <div>
                <label class="vw-label" for="sepa_from">Gültig ab</label>
                <input id="sepa_from" name="valid_from" type="date" class="vw-input">
            </div>
            <div>
                <label class="vw-label" for="sepa_until">Gültig bis</label>
                <input id="sepa_until" name="valid_until" type="date" class="vw-input">
            </div>
            <div class="md:col-span-2">
                <label class="vw-label" for="sepa_notes">Notiz</label>
                <textarea id="sepa_notes" name="notes" rows="2" class="vw-input"></textarea>
            </div>
            <div class="md:col-span-2">
                <button type="submit" class="vw-btn vw-btn-primary !py-2">Mandat anlegen</button>
            </div>
        </form>
    </x-form.section>
    @endif

    <x-form.section id="beitrag" title="Beitragsänderungen" tip="Typ/Beitrag ab Stichtag – greift bei Rechnungserzeugung und wird am Stichtag auf das Mitglied angewendet.">
        @if(($contributionChanges ?? collect())->isNotEmpty())
            <div class="vw-table-wrap mb-4 overflow-x-auto">
                <table class="table table-bordered w-full text-sm">
                    <thead>
                        <tr>
                            <th>Stichtag</th>
                            <th>Von → Nach</th>
                            <th>Sonderbeitrag</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($contributionChanges as $c)
                            <tr>
                                <td>{{ $c->effective_on->format('d.m.Y') }}</td>
                                <td>{{ $c->from_mitgliedsstatus ? \App\MemberType::nameFor($c->from_mitgliedsstatus) : "–" }} → {{ \App\MemberType::nameFor($c->to_mitgliedsstatus) }}</td>
                                <td>{{ $c->custom_beitrag !== null ? number_format($c->custom_beitrag, 2, ',', '.').' €' : '–' }}</td>
                                <td>
                                    @if($c->status === 'scheduled') geplant
                                    @elseif($c->status === 'applied') angewendet
                                    @else storniert
                                    @endif
                                    @if($c->isAutoConversion())
                                        <span class="ml-1 text-[11px] uppercase tracking-wide text-slate-400">automatisch</span>
                                    @endif
                                </td>
                                <td>
                                    @if($c->status === 'scheduled')
                                        <form method="POST" action="{{ route('contributionChanges.cancel', $c->id) }}" onsubmit="return confirm('Geplante Änderung stornieren?');">
                                            @csrf
                                            <button type="submit" class="vw-btn vw-btn-ghost !py-1 !px-2 !text-xs">Stornieren</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <form method="POST" action="{{ route('contributionChanges.store', $data->id) }}" class="grid gap-3 md:grid-cols-2">
            @csrf
            <div>
                <label class="vw-label" for="cc_effective">Stichtag</label>
                <input id="cc_effective" name="effective_on" type="date" class="vw-input" required value="{{ now()->toDateString() }}">
            </div>
            <div>
                <label class="vw-label" for="cc_to">Neuer Mitgliedstyp</label>
                <select id="cc_to" name="to_mitgliedsstatus" class="vw-input" required>
                    @foreach(\App\MemberType::query()->selectable()->ordered()->get() as $opt)
                        <option value="{{ $opt->code }}" @selected($data->mitgliedsstatus === $opt->code)>{{ $opt->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="vw-label" for="cc_custom">Sonderbeitrag (€, optional)</label>
                <input id="cc_custom" name="custom_beitrag" type="number" step="0.01" min="0" class="vw-input" placeholder="leer = Jahresbeitrag der Mitgliedsart">
            </div>
            <div>
                <label class="vw-label" for="cc_note">Notiz</label>
                <input id="cc_note" name="note" type="text" class="vw-input">
            </div>
            <div class="md:col-span-2 flex flex-wrap items-center gap-3">
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="apply_now" value="1">
                    Sofort anwenden, falls Stichtag ≤ heute
                </label>
                <button type="submit" class="vw-btn vw-btn-primary !py-2">Änderung planen</button>
            </div>
        </form>
    </x-form.section>

    <x-form.section title="Kommunikation / DSGVO">
        <label class="flex items-start gap-2 text-sm text-slate-700">
            <input type="checkbox" name="newsletter_opt_out" value="1" class="mt-1" @checked(old('newsletter_opt_out', $data->newsletter_opt_out))>
            <span>Newsletter-Abmeldung aktiv (Beitrags- und Mahnmails bleiben möglich)</span>
        </label>
        <p class="mt-2 text-xs text-slate-500">
            @if($data->welcome_mail_sent_at)
                Willkommen zuletzt: {{ $data->welcome_mail_sent_at->format('d.m.Y H:i') }}.
            @endif
            @if($data->exit_mail_sent_at)
                Austritt zuletzt: {{ $data->exit_mail_sent_at->format('d.m.Y H:i') }}.
            @endif
        </p>
    </x-form.section>

    <x-form.section title="Aufnahme-Checkliste" tip="Einfacher Onboarding-Workflow – wird mit der Freigabe verknüpft.">
        <p class="mb-3 text-sm text-slate-500">
            Fortschritt: {{ $checklistProgress['done'] ?? 0 }}/{{ $checklistProgress['total'] ?? 0 }}
            ({{ $checklistProgress['percent'] ?? 0 }}%)
        </p>
        <div class="space-y-2">
            @foreach(($checklistItems ?? []) as $key => $label)
                <label class="flex items-start gap-2 text-sm text-slate-700">
                    @if($key === 'freigabe' && $data->approved)
                        <input type="hidden" name="checklist[{{ $key }}]" value="1">
                        <input type="checkbox" class="mt-1" checked disabled>
                    @else
                        <input type="checkbox" name="checklist[{{ $key }}]" value="1" class="mt-1"
                               @checked(!empty($checklist[$key]))>
                    @endif
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </x-form.section>

    <x-form.section title="Status & Zeiträume" tip="Kündigungen greifen immer zum Jahresletzten.">
        <div class="form-group">
            <label class="col-md-4 control-label" for="mitgliedsstatus">Mitgliedsart</label>
            <div class="col-md-5">
                <select id="mitgliedsstatus" name="mitgliedsstatus" class="form-control">
                    @foreach($typeOptions as $opt)
                        <option value="{{ $opt->code }}" @selected($data->mitgliedsstatus === $opt->code)>{{ $opt->name }}@unless($opt->active) (inaktiv)@endunless</option>
                    @endforeach
                    @if(!$typeOptions->contains('code', $data->mitgliedsstatus))
                        <option value="{{ $data->mitgliedsstatus }}" selected>{{ $data->mitgliedsstatus }} (unbekannt)</option>
                    @endif
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label" for="status">Status</label>
            <div class="col-md-5">
                <select id="status" name="status" class="form-control">
                    <option value="a" @if($data->status=="a") selected @endif>gekündigt</option>
                    <option value="b" @if($data->status=="b") selected @endif>ausgeschieden</option>
                    <option value="c" @if($data->status=="c") selected @endif>insolvent</option>
                    <option value="d" @if($data->status=="d") selected @endif>aktiv</option>
                    <option value="e" @if($data->status=="e") selected @endif>passiv (Debitor/Kreditor)</option>
                    <option value="f" @if($data->status=="f") selected @endif>(noch) nicht zugewiesen</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label" for="datepickerEintritt">Eintrittsdatum</label>
            <div class="col-md-4">
                <input id="datepickerEintritt" name="datepickerEintritt">
            </div>
        </div>
        <div id="austrittDiv">
            <div class="form-group">
                <label class="col-md-4 control-label" for="datepickerAustritt">
                    Austrittsdatum
                    <span id="austrittHintDiv"> (Kündigungen immer zum Jahresletzten)</span>
                </label>
                <div class="col-md-4">
                    <input id="datepickerAustritt" name="datepickerAustritt">
                </div>
            </div>
        </div>

        @if($data->approved == false)
            <div class="form-group">
                <p class="mb-3 text-sm text-slate-600">
                    Dieses Mitglied ist noch unbestätigt. Mit dem Toggle und „Speichern“ wird die Anmeldung final bestätigt – dabei wird automatisch die Willkommensmail versendet.
                </p>
                <input type="checkbox" class="approveToggle" onchange="approveToggle()" data-toggle="toggle" name="approved_toggle" id="approved_toggle" data-on="Anmeldung&nbsp;bestätigen" data-off="unbestätigt&nbsp;lassen">
                <input type="hidden" name="approve_set" id="approve_set" value="0">
            </div>
        @endif

        @if($data->status === 'a')
            <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3">
                <p class="text-sm text-amber-900">
                    Kündigung zum {{ $data->kuendigung?->format('d.m.Y') ?: '—' }}.
                    Bestätigung erfolgt über den Button unter dem Formular (setzt Status auf „ausgeschieden“ + Austrittsmail).
                </p>
            </div>
        @endif
    </x-form.section>

    @php
        $mailContacts = $data->persons->where('type', 'a')->values();
        $mailSlots = max(5, $mailContacts->count() + 1);
    @endphp
    <x-form.section
        title="Zusätzliche Mailkontakte"
        description="Newsletter-/Mailempfänger dieses Mitglieds. Jede Person erhält eine eigene Mail (kein CC) – Vor- und Nachname stehen als Platzhalter zur Verfügung."
        class="mt-4"
    >
        <div class="vw-table-wrap">
            <table class="table table-bordered w-full" id="mailcontacts-edit">
                <thead>
                    <tr>
                        <th>Anrede</th>
                        <th>Vorname</th>
                        <th>Nachname</th>
                        <th>E-Mail</th>
                    </tr>
                </thead>
                <tbody>
                    @for($i = 1; $i <= $mailSlots; $i++)
                        @php $contact = $mailContacts->get($i - 1); @endphp
                        <tr>
                            <td>
                                <input type="hidden" name="mail{{ $i }}_id" value="{{ $contact->id ?? '' }}">
                                <select name="mail{{ $i }}anrede" class="form-control">
                                    <option value="Herr" @selected(($contact->anrede ?? 'Herr') === 'Herr')>Herr</option>
                                    <option value="Frau" @selected(($contact->anrede ?? '') === 'Frau')>Frau</option>
                                </select>
                            </td>
                            <td>
                                <input name="mail{{ $i }}vorname" type="text" class="form-control input-md" value="{{ $contact->vorname ?? '' }}" placeholder="Vorname">
                            </td>
                            <td>
                                <input name="mail{{ $i }}nachname" type="text" class="form-control input-md" value="{{ $contact->nachname ?? '' }}" placeholder="Nachname">
                            </td>
                            <td>
                                <input name="mail{{ $i }}mail" type="email" class="form-control input-md" value="{{ $contact->email ?? '' }}" placeholder="name@example.org">
                            </td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>
        <p class="mt-2 text-xs text-slate-500">Leere Zeilen werden ignoriert. E-Mail leeren und speichern löscht den Kontakt.</p>
    </x-form.section>

    <x-form.actions>
        <button style="cursor:pointer" type="submit" class="vw-btn vw-btn-primary">Speichern</button>
        <a class="vw-btn vw-btn-ghost" href="{{ route('members') }}">Abbrechen</a>
        <a class="vw-btn vw-btn-danger" href="{{ action([\App\Http\Controllers\MemberController::class, 'delete'],['id'=>$data->id]) }}">Löschen</a>
    </x-form.actions>
</form>

<div class="mt-4 flex flex-wrap gap-2">
    <form method="POST" action="{{ route('members.selfServiceLinks', $data->id) }}">
        @csrf
        <button type="submit" class="vw-btn vw-btn-ghost !py-1.5 !text-sm">Selbstauskunfts-Links senden</button>
    </form>
    @if($data->approved)
        <form method="POST" action="{{ route('members.resendWelcome', $data->id) }}">
            @csrf
            <button type="submit" class="vw-btn vw-btn-ghost !py-1.5 !text-sm">Willkommensmail erneut senden</button>
        </form>
    @endif
    @if($data->status === 'a')
        <form method="POST" action="{{ route('members.confirmCancellation', $data->id) }}" onsubmit="return confirm('Kündigung bestätigen und Status auf ausgeschieden setzen?');">
            @csrf
            <button type="submit" class="vw-btn vw-btn-primary !py-1.5 !text-sm">Kündigung bestätigen</button>
        </form>
    @endif
</div>

<div class="mt-8 grid gap-6 lg:grid-cols-2">
    <div class="vw-panel p-5">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-semibold text-vw-ink">Aufgaben</h3>
            <a href="{{ route('tasks') }}" class="text-sm text-vw-deep hover:underline">alle</a>
        </div>
        @if(!empty($pendingChange))
            <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm">
                <p class="font-medium text-amber-900">Offene Selbstauskunfts-Änderung</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('tasks.reviewChange', $pendingChange->id) }}">
                        @csrf
                        <input type="hidden" name="decision" value="approve">
                        <button class="vw-btn vw-btn-primary !py-1 !text-xs">Übernehmen</button>
                    </form>
                    <form method="POST" action="{{ route('tasks.reviewChange', $pendingChange->id) }}">
                        @csrf
                        <input type="hidden" name="decision" value="reject">
                        <button class="vw-btn vw-btn-ghost !py-1 !text-xs">Ablehnen</button>
                    </form>
                </div>
            </div>
        @endif
        <ul class="mt-3 space-y-2 text-sm">
            @forelse(($tasks ?? []) as $task)
                <li class="rounded-lg border border-vw-line px-3 py-2">
                    <div class="font-medium">{{ $task->title }}</div>
                    <div class="text-xs text-slate-500">{{ $task->status }} · {{ $task->due_on?->format('d.m.Y') ?: 'ohne Termin' }}</div>
                </li>
            @empty
                <li class="text-slate-500">Keine Aufgaben für dieses Mitglied.</li>
            @endforelse
        </ul>
        <form method="POST" action="{{ route('tasks.store') }}" class="mt-4 space-y-2">
            @csrf
            <input type="hidden" name="member_id" value="{{ $data->id }}">
            <input name="title" class="form-control" placeholder="Neue Aufgabe…" required>
            <button class="vw-btn vw-btn-ghost !py-1.5 !text-sm">Aufgabe anlegen</button>
        </form>
    </div>

    <div class="vw-panel p-5">
        <h3 class="text-base font-semibold text-vw-ink">Änderungshistorie</h3>
        <ul class="mt-3 space-y-2 text-sm">
            @forelse(($auditLogs ?? []) as $log)
                <li class="rounded-lg border border-vw-line px-3 py-2">
                    <div class="font-medium">{{ $log->action }}</div>
                    <div class="text-xs text-slate-500">{{ $log->created_at?->format('d.m.Y H:i') }}</div>
                    @if(!empty($log->meta['changes']))
                        <div class="mt-1 text-xs text-slate-600">
                            @foreach($log->meta['changes'] as $field => $diff)
                                <div>{{ $field }}: {{ is_array($diff) ? (($diff['from'] ?? '–').' → '.($diff['to'] ?? '–')) : $diff }}</div>
                            @endforeach
                        </div>
                    @endif
                </li>
            @empty
                <li class="text-slate-500">Noch keine Historieneinträge.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
