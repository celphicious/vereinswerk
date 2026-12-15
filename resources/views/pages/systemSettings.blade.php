@extends('layouts.app')

@section('heading', 'Systemeinstellungen')
@section('subheading', 'SMTP und weitere Konfiguration ohne Shell-Zugriff')

@section('actions')
    <a href="{{ route('admins') }}" class="vw-btn vw-btn-ghost !py-2 !text-sm">Zur Adminverwaltung</a>
@endsection

@section('content')
<div class="vw-form space-y-4">
    <x-form.section title="E-Mail / SMTP" :collapsible="false">
        <p class="mb-4 text-sm text-slate-500">
            Die Werte werden in der Datenbank gespeichert (Passwort verschlüsselt) und gelten sofort; ein laufender Queue-Worker wird automatisch neu gestartet.
        </p>
        <form method="POST" action="{{ route('systemSettings.update') }}" class="space-y-4">
            @csrf
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="vw-label" for="mail_mailer">Mailer</label>
                    <select name="mail_mailer" id="mail_mailer" class="vw-input">
                        @foreach(['smtp' => 'SMTP', 'log' => 'Log (nur lokal)', 'sendmail' => 'Sendmail', 'array' => 'Array (Tests)'] as $val => $label)
                            <option value="{{ $val }}" @selected(($settings['mail_mailer'] ?? '') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="vw-label" for="mail_host">SMTP-Host</label>
                    <input type="text" name="mail_host" id="mail_host" class="vw-input" value="{{ $settings['mail_host'] ?? '' }}" autocomplete="off">
                </div>
                <div>
                    <label class="vw-label" for="mail_port">Port</label>
                    <input type="text" name="mail_port" id="mail_port" class="vw-input" value="{{ $settings['mail_port'] ?? '' }}" autocomplete="off">
                </div>
                <div>
                    <label class="vw-label" for="mail_encryption">Verschlüsselung</label>
                    <select name="mail_encryption" id="mail_encryption" class="vw-input">
                        <option value="" @selected(($settings['mail_encryption'] ?? '') === '')>Keine</option>
                        <option value="tls" @selected(($settings['mail_encryption'] ?? '') === 'tls')>TLS</option>
                        <option value="ssl" @selected(($settings['mail_encryption'] ?? '') === 'ssl')>SSL</option>
                    </select>
                </div>
                <div>
                    <label class="vw-label" for="mail_username">Benutzername</label>
                    <input type="text" name="mail_username" id="mail_username" class="vw-input" value="{{ $settings['mail_username'] ?? '' }}" autocomplete="off">
                </div>
                <div>
                    <label class="vw-label" for="mail_password">Passwort</label>
                    <input type="password" name="mail_password" id="mail_password" class="vw-input" value="" placeholder="{{ !empty($settings['mail_password']) ? '•••••••• (unverändert lassen)' : '' }}" autocomplete="new-password">
                    <p class="mt-1 text-xs text-slate-500">Leer lassen = bestehendes Passwort behalten.</p>
                </div>
                <div>
                    <label class="vw-label" for="mail_from_address">Absender-Adresse</label>
                    <input type="email" name="mail_from_address" id="mail_from_address" class="vw-input" value="{{ $settings['mail_from_address'] ?? '' }}">
                </div>
                <div>
                    <label class="vw-label" for="mail_from_name">Absender-Name</label>
                    <input type="text" name="mail_from_name" id="mail_from_name" class="vw-input" value="{{ $settings['mail_from_name'] ?? '' }}">
                </div>
            </div>

            <div class="border-t border-vw-line pt-4">
                <h3 class="mb-3 text-sm font-semibold text-vw-ink">OpenAI (optional, AI-Textentwurf)</h3>
                <div class="grid gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label class="vw-label" for="openai_api_key">API-Key</label>
                        <input type="password" name="openai_api_key" id="openai_api_key" class="vw-input" value="" placeholder="{{ !empty($settings['openai_api_key']) ? '•••••••• (unverändert lassen)' : '' }}" autocomplete="new-password">
                    </div>
                    <div>
                        <label class="vw-label" for="openai_model">Modell</label>
                        <input type="text" name="openai_model" id="openai_model" class="vw-input" value="{{ $settings['openai_model'] ?? 'gpt-4o-mini' }}">
                    </div>
                    <div>
                        <label class="vw-label" for="openai_base_url">Base-URL</label>
                        <input type="text" name="openai_base_url" id="openai_base_url" class="vw-input" value="{{ $settings['openai_base_url'] ?? 'https://api.openai.com/v1' }}">
                    </div>
                </div>
            </div>

            <div class="border-t border-vw-line pt-4">
                <h3 class="mb-1 text-sm font-semibold text-vw-ink">Mailversand: Batches &amp; Stundenlimit</h3>
                <p class="mb-3 text-xs text-slate-500">
                    Begrenzt, wie schnell Serienmails (z. B. Jahresbeiträge, Newsletter) versendet werden – schont den Mailserver
                    und Zustellraten bei größeren Verteilern. 0 = unbegrenzt.
                </p>
                <div class="grid gap-4 md:grid-cols-3">
                    <div class="md:col-span-3">
                        <label class="flex items-center gap-2 text-sm text-slate-700" for="mail_batch_enabled">
                            <input type="checkbox" name="mail_batch_enabled" id="mail_batch_enabled" value="1" @checked($settings['mail_batch_enabled'] ?? false)>
                            <span>Mails in Batches versenden (statt alle sofort hintereinander)</span>
                        </label>
                    </div>
                    <div>
                        <label class="vw-label" for="mail_batch_size">Batch-Größe (Mails)</label>
                        <input type="number" min="1" name="mail_batch_size" id="mail_batch_size" class="vw-input" value="{{ $settings['mail_batch_size'] ?? 20 }}">
                    </div>
                    <div>
                        <label class="vw-label" for="mail_hourly_limit">Limit Mails/Stunde</label>
                        <input type="number" min="0" name="mail_hourly_limit" id="mail_hourly_limit" class="vw-input" value="{{ $settings['mail_hourly_limit'] ?? 0 }}">
                        <p class="mt-1 text-xs text-slate-500">0 = unbegrenzt</p>
                    </div>
                </div>
            </div>

            <div class="border-t border-vw-line pt-4">
                <h3 class="mb-1 text-sm font-semibold text-vw-ink">E-Mail-Testmodus &amp; Statusberichte</h3>
                <p class="mb-3 text-xs text-slate-500">
                    Im Testmodus werden keine Mails an Personen/Mandanten versendet (auch keine Mahnungen).
                    Registrierungsmails bei Neuanmeldungen laufen weiter. Serienversand wird nur simuliert;
                    ggf. geht ein Statusbericht an die hinterlegten Empfänger.
                </p>

                @if(!empty($settings['mail_test_mode']))
                    <p class="mb-3 rounded border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                        Testmodus ist derzeit <strong>aktiv</strong>.
                    </p>
                @endif

                <div class="mb-4">
                    <label class="flex items-center gap-2 text-sm text-slate-700" for="mail_test_mode">
                        <input type="checkbox" name="mail_test_mode" id="mail_test_mode" value="1" @checked($settings['mail_test_mode'] ?? false)>
                        <span>E-Mail-Testmodus aktivieren</span>
                    </label>
                </div>

                <div class="mb-4 max-w-md">
                    <label class="vw-label" for="mail_status_report_scope">Statusberichte versenden für</label>
                    <select name="mail_status_report_scope" id="mail_status_report_scope" class="vw-input">
                        <option value="none" @selected(($settings['mail_status_report_scope'] ?? '') === 'none')>Keine</option>
                        <option value="invoices" @selected(($settings['mail_status_report_scope'] ?? 'invoices') === 'invoices')>Nur Rechnungsmails</option>
                        <option value="all" @selected(($settings['mail_status_report_scope'] ?? '') === 'all')>Alle Serienmails</option>
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Gilt im Normalbetrieb und im Testmodus.</p>
                </div>

                <h4 class="mb-2 text-sm font-semibold text-vw-ink">Statusbericht-Empfänger</h4>
                <p class="mb-3 text-xs text-slate-500">Leere E-Mail-Zeilen werden beim Speichern ignoriert.</p>
                <div id="reportRecipients" class="space-y-3">
                    @forelse(($reportRecipients ?? collect()) as $recipient)
                        <div class="report-recipient-row grid gap-2 md:grid-cols-2 rounded border border-vw-line p-3">
                            <div>
                                <label class="vw-label">Name (optional)</label>
                                <input name="report_name[]" type="text" class="vw-input" placeholder="Name" value="{{ $recipient->name }}">
                            </div>
                            <div>
                                <label class="vw-label">E-Mail</label>
                                <input name="report_email[]" type="email" class="vw-input" placeholder="E-Mail" value="{{ $recipient->email }}">
                            </div>
                            <div class="md:col-span-2">
                                <button type="button" class="vw-btn vw-btn-danger !py-1 !text-xs remove-report-recipient">Entfernen</button>
                            </div>
                        </div>
                    @empty
                        <div class="report-recipient-row grid gap-2 md:grid-cols-2 rounded border border-vw-line p-3">
                            <div>
                                <label class="vw-label">Name (optional)</label>
                                <input name="report_name[]" type="text" class="vw-input" placeholder="Name" value="">
                            </div>
                            <div>
                                <label class="vw-label">E-Mail</label>
                                <input name="report_email[]" type="email" class="vw-input" placeholder="E-Mail" value="">
                            </div>
                            <div class="md:col-span-2">
                                <button type="button" class="vw-btn vw-btn-danger !py-1 !text-xs remove-report-recipient">Entfernen</button>
                            </div>
                        </div>
                    @endforelse
                </div>
                <button type="button" class="vw-btn vw-btn-ghost !py-2 !text-sm mt-3" id="addReportRecipient">+ Empfänger hinzufügen</button>
            </div>

            <div class="border-t border-vw-line pt-4">
                <h3 class="mb-1 text-sm font-semibold text-vw-ink">SEPA / Lastschrift</h3>
                <p class="mb-3 text-xs text-slate-500">
                    Gläubiger-Identifikationsnummer für Mandatstexte im Selbstauskunfts-Portal.
                    Name und Adresse kommen aus den Rechnungseinstellungen (Vereinsabsender).
                </p>
                <div class="mb-4">
                    <label class="flex items-center gap-2 text-sm text-slate-700" for="sepa_iban_checks">
                        <input type="checkbox" name="sepa_iban_checks" id="sepa_iban_checks" value="1" @checked($settings['sepa_iban_checks'] ?? true)>
                        <span>SEPA-Mandate und IBAN-Pflicht prüfen</span>
                    </label>
                    <p class="mt-1 text-xs text-slate-500">
                        Aus: IBAN/Bank/BIC sind bei Neuanmeldungen optional, fehlende IBANs erzeugen keine Aufgabe,
                        der Menüpunkt SEPA-Mandate und das SEPA-Formular in der Selbstauskunft sind ausgeblendet.
                        Bestehende Mandate bleiben erhalten.
                    </p>
                </div>
                <div class="max-w-md">
                    <label class="vw-label" for="sepa_creditor_id">Gläubiger-ID</label>
                    <input type="text" name="sepa_creditor_id" id="sepa_creditor_id" class="vw-input"
                           value="{{ $settings['sepa_creditor_id'] ?? '' }}"
                           placeholder="z.B. DE98ZZZ09999999999" maxlength="35">
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="vw-btn vw-btn-primary">Einstellungen speichern</button>
            </div>
        </form>
    </x-form.section>
</div>

<script>
    document.getElementById('addReportRecipient').addEventListener('click', function () {
        var container = document.getElementById('reportRecipients');
        var row = document.createElement('div');
        row.className = 'report-recipient-row grid gap-2 md:grid-cols-2 rounded border border-vw-line p-3';
        row.innerHTML = '<div><label class="vw-label">Name (optional)</label><input name="report_name[]" type="text" class="vw-input" placeholder="Name" value=""></div><div><label class="vw-label">E-Mail</label><input name="report_email[]" type="email" class="vw-input" placeholder="E-Mail" value=""></div><div class="md:col-span-2"><button type="button" class="vw-btn vw-btn-danger !py-1 !text-xs remove-report-recipient">Entfernen</button></div>';
        container.appendChild(row);
    });
    document.getElementById('reportRecipients').addEventListener('click', function (e) {
        if (e.target && e.target.classList.contains('remove-report-recipient')) {
            var rows = document.querySelectorAll('.report-recipient-row');
            if (rows.length > 1) {
                e.target.closest('.report-recipient-row').remove();
            } else {
                var inputs = e.target.closest('.report-recipient-row').querySelectorAll('input');
                inputs.forEach(function (input) { input.value = ''; });
            }
        }
    });
</script>
@endsection
