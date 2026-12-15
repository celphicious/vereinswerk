@extends('layouts.app')

@section('heading', 'Mailversand')
@section('subheading', 'Serienmails vorbereiten und versenden')

@push('headstyle')
<style>
    .fake-link {
        color: var(--vw-deep);
        text-decoration: underline;
        cursor: pointer;
        font-weight: 600;
    }
    .fake-link:hover {
        color: var(--vw-ink);
    }
</style>
@endpush

@php
    use App\Services\UnlayerDesignHelper;

    $initialDesign = null;
    $initialBody = null;
    if (!empty($preText)) {
        $plain = trim(preg_replace('/\s+/', ' ', strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>'], "\n", $preText))));
        $plain = html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($plain !== '') {
            $initialDesign = UnlayerDesignHelper::textDesign($plain);
        }
    }
    if (!$initialDesign) {
        $initialDesign = UnlayerDesignHelper::textDesign('Sehr geehrte Damen und Herren,');
    }
@endphp

@push('headscript')
<script>
function plainFromHtml(html) {
    var container = document.createElement('div');
    container.innerHTML = html || '';
    return (container.textContent || container.innerText || '').trim();
}

$(document).ready(function() {
    $("#sendTestBtn").click(function(e) {
        e.preventDefault();
        $.ajax({
            type: "POST",
            url: "/sendTestMail",
            data: {
                text: $('input[name="mailtexteditor"]').val(),
                selmembers: $('#mailsubject').val(),
            },
            beforeSend: function (request) {
                return request.setRequestHeader('X-CSRF-Token', "{{ csrf_token() }}");
            },
            success: function(response){ console.log(response); },
            error: function() { console.log('error'); }
        });
    });

    $('#billperiodopt').hide();
    let tabID = localStorage.getItem('activeMailTab');
    const urlTab = new URLSearchParams(window.location.search).get('tab');
    if (urlTab === 'settings') {
        tabID = '#tab3';
    } else if (urlTab === 'archive') {
        tabID = '#tab2';
    } else if (urlTab === 'new') {
        tabID = '#tab1';
    }
    if($(tabID) != null && $(tabID).length){
        if("{{ $preSub }}" != "" && urlTab !== 'settings'){
            $("#tab1").tab('show');
            $('a[href="#tab1"]').addClass('active');
        }else{
            $(tabID).tab('show');
            $('a[href="'+tabID+'"]').addClass('active');
            $('.nav-tabs .nav-link').removeClass('active');
            $('a[href="'+tabID+'"]').addClass('active');
            $('.tab-pane').removeClass('active show');
            $(tabID).addClass('active show');
        }
    }else{
        $("#tab1").tab('show');
        $('a[href="#tab1"]').addClass('active');
    }

    $('a[data-toggle="tab"]').on('shown.bs.tab', function(event) {
        localStorage.setItem('activeMailTab', $(event.target).attr('href'));
    });

    $('#toggleButton').change(function() {
        if($(this).prop('checked')){
            $('#singlebill').prop('disabled', false);
            $('.selectpicker').selectpicker('refresh');
            $('#selOrAll').val("sel");
        }else{
            $('#singlebill').prop('disabled', true);
            $('.selectpicker').selectpicker('refresh');
            $('#selOrAll').val("all");
        }
    });

    updateSelectOrder($('#singlebill'));
    $('#singlebill').on('change', function() {
        updateSelectOrder($(this));
    });

    $('#withBills').click(function() {
        if($(this).is(':checked')) {
            $('#billperiodopt').show();
        } else {
            $('#billperiodopt').hide();
        }
    });

    $('#tempNewsletter').click(function() {
        $('#withBills').prop("checked", false);
        $('#withMailcontacts').prop("checked", true);
        $('#filter_exclude_newsletter_opt_out').prop("checked", true);
        $('#withSelfServiceLink').prop("checked", false);
        $('#billperiodopt').hide();
    });

    $('#tempFee').click(function() {
        $('#withBills').prop("checked", true);
        $('#withMailcontacts').prop("checked", false);
        $('#filter_exclude_newsletter_opt_out').prop("checked", false);
        $('#withSelfServiceLink').prop("checked", false);
        $('#billperiodopt').show();
    });

    $('#mailTemplateSelect').on('change', function() {
        var id = $(this).val();
        if (!id) return;
        var tpl = (window.vwMailTemplates || {})[id];
        if (!tpl) return;
        var year = '{{ now()->year }}';
        var subject = (tpl.subject || '').toString().replace(/\{\{jahr\}\}/gi, year);
        $('#mailsubject').val(subject);
        if (tpl.design) {
            var designJson = JSON.stringify(tpl.design).replace(/\{\{jahr\}\}/gi, year);
            var design = null;
            try { design = JSON.parse(designJson); } catch (e) { design = tpl.design; }
            window.dispatchEvent(new CustomEvent('unlayer-load-design', { detail: { design: design } }));
        }
    });

    $('#aiDraftBtn').on('click', function() {
        var prompt = ($('#aiPrompt').val() || '').trim();
        if (prompt.length < 5) {
            $('#aiDraftStatus').text('Bitte etwas mehr Kontext eingeben.');
            return;
        }
        var $btn = $(this);
        $btn.prop('disabled', true);
        $('#aiDraftStatus').text('Generiere …');
        $.ajax({
            type: 'POST',
            url: '{{ route('draftAiMail') }}',
            data: {
                prompt: prompt,
                tone: $('#aiTone').val(),
                _token: '{{ csrf_token() }}'
            },
            success: function(res) {
                if (!res.success) {
                    $('#aiDraftStatus').text(res.error || 'Fehler');
                    return;
                }
                $('#mailsubject').val(res.subject);
                var plain = plainFromHtml(res.body);
                var design = window.vwBuildUnlayerTextDesign
                    ? window.vwBuildUnlayerTextDesign(plain)
                    : null;
                window.dispatchEvent(new CustomEvent('unlayer-load-design', {
                    detail: design ? { design: design } : { body: res.body }
                }));
                $('#aiDraftStatus').text('Vorschlag eingefügt – bitte prüfen.');
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Anfrage fehlgeschlagen';
                $('#aiDraftStatus').text(msg);
            },
            complete: function() {
                $btn.prop('disabled', false);
            }
        });
    });

    $("#myInput").on("keyup", function() {
        var value = $(this).val().toLowerCase();
        $("#myTable tr").filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });

    function checkDispatchLock() {
        $.getJSON('{{ url('/mailStatus') }}', function(res) {
            if (res.active) {
                var pct = res.total > 0 ? Math.round((res.sent / res.total) * 100) : 0;
                $('#dispatchLockBanner')
                    .html('<i class="fas fa-hourglass-half"></i> Ein Mailversand läuft aktuell (' + res.sent + '/' + res.total + ', ' + pct + '%) – neuer Versand ist erst danach möglich.')
                    .show();
                $('#tab1 button[type="submit"]').addClass('opacity-50 pointer-events-none').attr('aria-disabled', 'true');
            } else {
                $('#dispatchLockBanner').hide();
                $('#tab1 button[type="submit"]').removeClass('opacity-50 pointer-events-none').removeAttr('aria-disabled');
            }
        });
    }
    checkDispatchLock();
    setInterval(checkDispatchLock, 5000);
});

function updateSelectOrder($ref){
    var selected = $ref.find('option:selected'),
        rest = $ref.find('option:not(:selected)');
    var sorter = (a, b) => {
        let aName = a.innerText.toLowerCase(),
            bName = b.innerText.toLowerCase();
        return ((aName < bName) ? -1 : ((aName > bName) ? 1 : 0));
    };
    $ref.append(selected.sort(sorter)).append(rest.sort(sorter));
    $ref.selectpicker('refresh');
}
</script>
@endpush

@section('content')
<div class="vw-form space-y-4">
    <x-form.section title="E-Mails" tip="Neue Serienmail schreiben oder versandte Mails im Archiv öffnen." :collapsible="false">
        <div class="tabbable">
            <ul class="nav nav-tabs vw-tabs">
                <li class="nav-item"><a class="nav-link" href="#tab1" data-toggle="tab">Neue E-Mail</a></li>
                <li class="nav-item"><a class="nav-link" href="#tab2" data-toggle="tab">Mailarchiv</a></li>
                <li class="nav-item"><a class="nav-link" href="#tab3" data-toggle="tab">Einstellungen</a></li>
            </ul>

            <div class="tab-content mt-5">
                <div class="tab-pane" id="tab1">
                    <div id="dispatchLockBanner" class="vw-toast vw-toast-warning mb-4" role="status" style="display:none;"></div>
                    <form class="form-horizontal vw-form" method="POST" action="{{ action([\App\Http\Controllers\DispatchController::class, 'previewMail']) }}" enctype="multipart/form-data">
                        @csrf

                        <div class="form-group">
                            <label class="control-label" for="toggleButton">Empfänger</label>
                            <div class="mt-2 flex flex-wrap items-center gap-3">
                                <input type="checkbox" data-toggle="toggle" name="toggleButton" id="toggleButton" data-on="Einzelunternehmen" data-off="Alle&nbsp;Mitglieder&nbsp;(Basis)" data-width="220px">
                                <input type="hidden" name="selOrAll" id="selOrAll" value="all">
                                <select id="singlebill" name="singlebill[]" multiple disabled class="selectpicker" data-live-search="true" required multiple>
                                    @foreach($members as $member)
                                        <option value="{{$member->id}}">{{$member->display_name}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mt-4 rounded-xl border border-vw-line bg-white p-4">
                                <h4 class="text-sm font-semibold text-vw-ink">Smart-Filter (kombinierbar)</h4>
                                <p class="mt-1 text-xs text-slate-500">Filter gelten für „alle“ und für die Einzelauswahl. Die Empfängerliste erscheint in der Vorschau.</p>
                                <div class="mt-3 grid gap-4 md:grid-cols-2">
                                    <div>
                                        <label class="control-label">Status</label>
                                        <select name="filter_status[]" class="selectpicker form-control" multiple data-actions-box="true" data-live-search="true" title="Alle Status (Basis)">
                                            <option value="d">aktiv</option>
                                            <option value="e">passiv</option>
                                            <option value="a">gekündigt</option>
                                            <option value="b">ausgeschieden</option>
                                            <option value="c">insolvent</option>
                                            <option value="f">nicht zugewiesen</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="control-label">Mitgliedstyp</label>
                                        <select name="filter_mitgliedsstatus[]" class="selectpicker form-control" multiple data-actions-box="true" data-live-search="true" title="Alle Typen">
                                            @foreach(\App\MemberType::query()->where('active', true)->orWhere('is_system', true)->ordered()->get() as $typ)
                                                <option value="{{ $typ->code }}">{{ $typ->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="mt-3 space-y-2">
                                    <label class="flex items-start gap-2 text-sm text-slate-700">
                                        <input type="checkbox" name="filter_without_iban" value="1" class="mt-1">
                                        <span>nur ohne IBAN</span>
                                    </label>
                                    <label class="flex items-start gap-2 text-sm text-slate-700">
                                        <input type="hidden" name="filter_approved_only" value="0">
                                        <input type="checkbox" name="filter_approved_only" value="1" class="mt-1" checked>
                                        <span>nur freigegebene Mitglieder</span>
                                    </label>
                                    <label class="flex items-start gap-2 text-sm text-slate-700">
                                        <input type="checkbox" name="filter_exclude_newsletter_opt_out" id="filter_exclude_newsletter_opt_out" value="1" class="mt-1" checked>
                                        <span>Newsletter-Abmelder ausschließen (bei Beitragsversand wirkungslos)</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="control-label" for="mailsubject">Betreff</label>
                            <input id="mailsubject" name="mailsubject" type="text" placeholder="Betreff einfügen ..." value="{!! html_entity_decode($preSub) !!}" class="form-control input-md">
                        </div>

                        <div class="form-group">
                            <label class="control-label" for="mailtexteditor">Inhalt (zwischen Header und Footer)</label>
                            <p class="mt-1 text-xs text-slate-500">
                                Logo/Header und Impressum/Footer werden beim Versand aus den
                                <a href="#tab3" data-toggle="tab" class="fake-link">Mailversand-Einstellungen</a> eingefügt.
                                Hier nur den Textteil gestalten (Überschriften, Absätze, Buttons, Bilder).
                            </p>
                            <x-mail.placeholders-hint context="dispatch" :open="false" class="mt-2 mb-3" title="Platzhalter für Betreff und Inhalt" />
                            <x-mail.unlayer-editor
                                :initial-design="$initialDesign"
                                body-input-name="mailtexteditor"
                                :include-design-input="false"
                                min-height="680px"
                                class="mt-2"
                            />
                        </div>

                        <div class="rounded-xl border border-vw-line bg-slate-50/70 p-5">
                            <h3 class="text-base font-semibold text-vw-ink">Mailversandoptionen</h3>
                            <p class="mt-1 text-sm text-slate-500">
                                Vorlagen:
                                <span class="fake-link" id="tempNewsletter">Newsletter</span>
                                ·
                                <span class="fake-link" id="tempFee">Jahresbeiträge</span>
                                ·
                                <a href="{{ route('mailTemplates') }}">alle bearbeiten</a>
                                ·
                                <a href="{{ route('dispatchCockpit') }}">Versand-Cockpit</a>
                            </p>

                            <div class="mt-3">
                                <label class="control-label" for="mailTemplateSelect">Gespeicherte Vorlage einfügen</label>
                                <select id="mailTemplateSelect" class="form-control">
                                    <option value="">— Vorlage wählen —</option>
                                    @foreach(($templates ?? []) as $tpl)
                                        <option value="{{ $tpl->id }}">
                                            {{ \App\MailTemplate::categoryLabel($tpl->category) }}: {{ $tpl->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @php
                                    $mailTemplatePayload = collect($templates ?? [])->mapWithKeys(function ($tpl) {
                                        return [
                                            (string) $tpl->id => [
                                                'subject' => $tpl->subject,
                                                // Design unverändert mit Platzhaltern; Ersatz beim Einfügen im Browser
                                                'design' => $tpl->resolvedDesign(),
                                            ],
                                        ];
                                    });
                                @endphp
                                <script>
                                    window.vwMailTemplates = @json($mailTemplatePayload);
                                </script>
                            </div>

                            <div class="mt-4 rounded-lg border border-dashed border-vw-line bg-white p-4">
                                <h4 class="text-sm font-semibold text-vw-ink">AI-Textassistent</h4>
                                @if(!empty($aiEnabled))
                                    <p class="mt-1 text-xs text-slate-500">Stichworte eingeben – Vorschlag erscheint in Betreff und Editor. Vor dem Versand prüfen.</p>
                                    <textarea id="aiPrompt" class="form-control mt-2" rows="3" placeholder="z.B. höfliche Zahlungserinnerung für Jahresbeitrag 2026, 14 Tage überfällig"></textarea>
                                    <div class="mt-2 flex flex-wrap items-center gap-2">
                                        <select id="aiTone" class="form-control !w-auto">
                                            <option value="freundlich">freundlich</option>
                                            <option value="formell">formell</option>
                                            <option value="knapp">knapp</option>
                                        </select>
                                        <button type="button" id="aiDraftBtn" class="vw-btn vw-btn-primary !py-2 !text-sm">Text vorschlagen</button>
                                        <span id="aiDraftStatus" class="text-xs text-slate-500"></span>
                                    </div>
                                @else
                                    <p class="mt-1 text-xs text-amber-700">OPENAI_API_KEY in der .env setzen, dann erscheint hier der Assistent.</p>
                                @endif
                            </div>

                            <div class="mt-4 space-y-3">
                                <label class="flex items-start gap-2 text-sm text-slate-700" for="withMailcontacts">
                                    <input type="checkbox" name="withMailcontacts" id="withMailcontacts" value="withMailcontacts" class="mt-1">
                                    <span>an alle Mailkontakte des Mitglieds senden (statt nur Hauptkontakt)</span>
                                </label>

                                <label class="flex items-start gap-2 text-sm text-slate-700" for="withBills">
                                    <input type="checkbox" name="withBills" id="withBills" value="withBills" class="mt-1">
                                    <span>individuelle Beitragsrechnung anhängen</span>
                                </label>

                                <div id="billperiodopt" class="pl-6">
                                    <label class="control-label" for="billperiod">Abrechnungsjahr</label>
                                    <select id="billperiod" name="billperiod" class="selectpicker">
                                        <option value="{{ (now()->year)+1 }}">{{ (now()->year)+1 }}</option>
                                        <option value="{{ (now()->year) }}">{{ (now()->year) }}</option>
                                        <option value="{{ (now()->year)-1 }}">{{ (now()->year)-1 }}</option>
                                        <option value="{{ (now()->year)-2 }}">{{ (now()->year)-2 }}</option>
                                        <option value="{{ (now()->year)-3 }}">{{ (now()->year)-3 }}</option>
                                        <option value="{{ (now()->year)-4 }}">{{ (now()->year)-4 }}</option>
                                    </select>
                                </div>

                                <label class="flex items-start gap-2 text-sm text-slate-700" for="withSelfServiceLink">
                                    <input type="checkbox" name="withSelfServiceLink" id="withSelfServiceLink" value="1" class="mt-1">
                                    <span>persönlichen Selbstauskunfts-Link einfügen (Platzhalter <code>@{{selbstauskunft_url}}</code> oder automatisch am Ende)</span>
                                </label>

                                <div class="rounded-lg border border-dashed border-vw-line bg-white p-3">
                                    <p class="text-sm font-semibold text-vw-ink">Dokumente aus der Bibliothek</p>
                                    <p class="mt-1 text-xs text-slate-500">Feste Checkboxen je Kategorie – jeweils die aktive Version. <a href="{{ route('documents') }}">Dokumente verwalten</a></p>
                                    <div class="mt-2 space-y-2">
                                        @foreach(($documentCategories ?? []) as $catKey => $catLabel)
                                            @php $latest = ($latestDocuments ?? [])[$catKey] ?? null; @endphp
                                            <label class="flex items-start gap-2 text-sm text-slate-700">
                                                <input type="checkbox" name="doc_category[]" value="{{ $catKey }}" class="mt-1" @disabled(!$latest)>
                                                <span>
                                                    {{ $catLabel }}
                                                    @if($latest)
                                                        <span class="text-slate-500">– {{ $latest->title }}</span>
                                                    @else
                                                        <span class="text-amber-700">– noch nicht hinterlegt</span>
                                                    @endif
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="form-group !mb-0">
                                    <label class="control-label" for="mailattach">zusätzliche Datei-Anhänge</label>
                                    <input id="mailattach" name="mailattach[]" class="input-file" type="file" multiple>
                                </div>
                            </div>
                        </div>

                        <x-form.actions :sticky="false">
                            <button style="cursor:pointer" type="submit" class="vw-btn vw-btn-primary">Mail überprüfen</button>
                            <a class="vw-btn vw-btn-ghost" href="{{ route('home') }}">Abbrechen</a>
                        </x-form.actions>
                    </form>
                </div>

                <div class="tab-pane" id="tab2">
                    <div class="mb-3">
                        <input class="vw-input" id="myInput" type="text" placeholder="Versandte Mails suchen…">
                    </div>
                    <div class="vw-table-wrap max-h-[50rem] overflow-auto">
                        <table class="table table-bordered w-full">
                            <thead>
                                <tr>
                                    <th>Datum</th>
                                    <th>Sender</th>
                                    <th>Empfänger</th>
                                    <th>Betreff</th>
                                    <th>Optionen</th>
                                </tr>
                            </thead>
                            <tbody id="myTable">
                                @foreach($mails as $mail)
                                    <tr>
                                        <td>{{ $mail->created_at->format('d.m.Y // H:i') }} Uhr</td>
                                        <td>{{ \App\User::find($mail->author)->name }}</td>
                                        <td>{{ count($mail->recPersons()->get()) }}</td>
                                        <td>{{ $mail->betreff }}</td>
                                        <td>
                                            <div class="vw-action-group">
                                                <a class="vw-action" href="{{ url('showMail/'.$mail->id) }}" title="Ansehen" aria-label="Ansehen">
                                                    <i class="fas fa-glasses" aria-hidden="true"></i>
                                                </a>
                                                <a class="vw-action" href="{{ url('resendAsNew/'.$mail->id) }}" title="Als Vorlage erneut nutzen" aria-label="Als Vorlage erneut nutzen">
                                                    <i class="fas fa-retweet" aria-hidden="true"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">
                        {{ $mails->links() }}
                    </div>
                </div>

                <div class="tab-pane" id="tab3">
                    <form method="POST" action="{{ route('dispatch.layout') }}" class="vw-form space-y-4">
                        @csrf
                        <p class="text-sm text-slate-600">
                            Header (Logo) und Footer (Kontakt/Impressum) umschließen beim Versand den Inhalt aus Editor bzw. Vorlage –
                            analog zu den bisherigen Vereins-Mails.
                        </p>

                        <div>
                            <label class="control-label" for="mail_header_html">Header-HTML</label>
                            <textarea id="mail_header_html" name="mail_header_html" rows="10" class="form-control font-mono text-xs mt-1">{{ old('mail_header_html', $mailHeaderHtml ?? '') }}</textarea>
                        </div>

                        <div>
                            <label class="control-label" for="mail_footer_html">Footer-HTML</label>
                            <textarea id="mail_footer_html" name="mail_footer_html" rows="14" class="form-control font-mono text-xs mt-1">{{ old('mail_footer_html', $mailFooterHtml ?? '') }}</textarea>
                        </div>

                        <x-form.actions :sticky="false">
                            <button type="submit" class="vw-btn vw-btn-primary">Einstellungen speichern</button>
                            <button type="submit" name="reset_defaults" value="1" class="vw-btn vw-btn-ghost"
                                onclick="return confirm('Header und Footer auf Standard zurücksetzen?')">Standard wiederherstellen</button>
                        </x-form.actions>
                    </form>

                    <div class="mt-6">
                        <h3 class="text-base font-semibold text-vw-ink">Vorschau (mit Beispieltext)</h3>
                        <div class="mt-3 overflow-auto rounded-xl border border-vw-line bg-white p-2 max-h-[40rem]">
                            {!! $mailLayoutPreview ?? '' !!}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-form.section>
</div>
@endsection
