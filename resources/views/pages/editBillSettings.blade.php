@extends('layouts.app')

@section('heading', 'Rechnungseinstellungen')
@section('subheading', 'Hinweise, Empfänger und Vorgaben')

@section('actions')
    <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('billing') }}">Zum Rechnungswesen</a>
@endsection

@section('content')
<form class="form-horizontal vw-form" method="POST" action="{{ action([\App\Http\Controllers\BillingController::class, 'saveSettings']) }}" enctype="multipart/form-data">
    @csrf

    <x-form.section title="Steuer & Absender" tip="Diese Daten erscheinen auf den Rechnungs-PDFs." :collapsible="false">
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="mwstsatz">MwSt-Satz</label>
				                        <div class="col-md-5">
				                            <input id="mwstsatz" name="mwstsatz" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ ($settings->where('attribut','=','mwstsatz')->first())->wert }}">

				                        </div>
				                    </div>

				                  

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_name">Rechnung Name</label>
				                        <div class="col-md-5">
				                            <input id="club_name" name="club_name" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_name')->first()->wert }}">

				                        </div>
				                    </div>

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_phone">Rechnung Telefon</label>
				                        <div class="col-md-5">
				                            <input id="club_phone" name="club_phone" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_phone')->first()->wert }}">

				                        </div>
				                    </div>

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_fax">Rechnung Fax</label>
				                        <div class="col-md-5">
				                            <input id="club_fax" name="club_fax" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_fax')->first()->wert }}">

				                        </div>
				                    </div>

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_email">Rechnung Email</label>
				                        <div class="col-md-5">
				                            <input id="club_email" name="club_email" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_email')->first()->wert }}">

				                        </div>
				                    </div>

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_address">Rechnung Adresse</label>
				                        <div class="col-md-5">
				                            <input id="club_address" name="club_address" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_address')->first()->wert }}">

				                        </div>
				                    </div>

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_code">Rechnung Plz/Ort</label>
				                        <div class="col-md-5">
				                            <input id="club_code" name="club_code" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_code')->first()->wert }}">

				                        </div>
				                    </div>

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_website">Rechnung Webseite</label>
				                        <div class="col-md-5">
				                            <input id="club_website" name="club_website" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_website')->first()->wert }}">

				                        </div>
				                    </div>

    </x-form.section>

    <x-form.section title="Vorstand & Register">
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_vorstand1">Rechnung Vorstand 1</label>
				                        <div class="col-md-5">
				                            <input id="club_vorstand1" name="club_vorstand1" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_vorstand1')->first()->wert }}">

				                        </div>
				                    </div>

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_vorstand2">Rechnung Vorstand 2</label>
				                        <div class="col-md-5">
				                            <input id="club_vorstand2" name="club_vorstand2" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_vorstand2')->first()->wert }}">

				                        </div>
				                    </div>

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_vorstand3">Rechnung Vorstand 3</label>
				                        <div class="col-md-5">
				                            <input id="club_vorstand3" name="club_vorstand3" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_vorstand3')->first()->wert }}">

				                        </div>
				                    </div>

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_vorstand4">Rechnung Vorstand 4</label>
				                        <div class="col-md-5">
				                            <input id="club_vorstand4" name="club_vorstand4" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_vorstand4')->first()->wert }}">

				                        </div>
				                    </div>

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_vorstand5">Rechnung Vorstand 5</label>
				                        <div class="col-md-5">
				                            <input id="club_vorstand5" name="club_vorstand5" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_vorstand5')->first()->wert }}">

				                        </div>
				                    </div>

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_gericht">Rechnung Gericht</label>
				                        <div class="col-md-5">
				                            <input id="club_gericht" name="club_gericht" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_gericht')->first()->wert }}">

				                        </div>
				                    </div>

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_steuernr">Rechnung Steuernummer</label>
				                        <div class="col-md-5">
				                            <input id="club_steuernr" name="club_steuernr" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_steuernr')->first()->wert }}">

				                        </div>
				                    </div>

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_ustid">Rechnung UStId</label>
				                        <div class="col-md-5">
				                            <input id="club_ustid" name="club_ustid" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_ustid')->first()->wert }}">

				                        </div>
				                    </div>

    </x-form.section>

    <x-form.section title="Bankverbindung & Hinweis">
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_bank">Rechnung Bank</label>
				                        <div class="col-md-5">
				                            <input id="club_bank" name="club_bank" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_bank')->first()->wert }}">

				                        </div>
				                    </div>

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_iban">Rechnung IBAN</label>
				                        <div class="col-md-5">
				                            <input id="club_iban" name="club_iban" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_iban')->first()->wert }}">

				                        </div>
				                    </div>

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="club_bic">Rechnung BIC</label>
				                        <div class="col-md-5">
				                            <input id="club_bic" name="club_bic" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','club_bic')->first()->wert }}">

				                        </div>
				                    </div>

				                    <!-- Text input-->
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="bill_note">Rechnung Anmerkung</label>
				                        <div class="col-md-5">
				                            <input id="bill_note" name="bill_note" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $settings->where('attribut','=','bill_note')->first()->wert }}">

				                        </div>
				                    </div>

    </x-form.section>

    <x-form.section title="Mahnwesen-Textbausteine">
        <x-mail.placeholders-hint context="reminders" :open="false" class="mb-4" title="Platzhalter für Mahntexte" />
        @foreach([1 => 'Stufe 1 – Zahlungserinnerung', 2 => 'Stufe 2 – 1. Mahnung', 3 => 'Stufe 3 – 2. Mahnung (letzte Mahnung)'] as $stufe => $label)
            <div class="form-group">
                <label class="col-md-4 control-label" for="mahnung_stufe{{ $stufe }}_betreff">{{ $label }} – Betreff</label>
                <div class="col-md-5">
                    <input id="mahnung_stufe{{ $stufe }}_betreff" name="mahnung_stufe{{ $stufe }}_betreff" type="text" class="form-control input-md" value="{{ optional($settings->where('attribut','=','mahnung_stufe'.$stufe.'_betreff')->first())->wert }}">
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-4 control-label" for="mahnung_stufe{{ $stufe }}_text">{{ $label }} – Text</label>
                <div class="col-md-5">
                    <textarea id="mahnung_stufe{{ $stufe }}_text" name="mahnung_stufe{{ $stufe }}_text" rows="6" class="form-control">{{ optional($settings->where('attribut','=','mahnung_stufe'.$stufe.'_text')->first())->wert }}</textarea>
                </div>
            </div>
        @endforeach
    </x-form.section>

    <x-form.section title="Erinnerung vor Fälligkeit">
        <p class="mb-3 text-sm text-slate-500">Freundliche Erinnerung vor dem Fälligkeitsdatum – ohne Mahnstufe. Platzhalter wie bei Mahnungen.</p>
        <div class="form-group">
            <label class="col-md-4 control-label" for="zahlungserinnerung_tage_vorher">Tage vor Fälligkeit</label>
            <div class="col-md-5">
                <input id="zahlungserinnerung_tage_vorher" name="zahlungserinnerung_tage_vorher" type="number" min="1" max="60" class="form-control input-md" value="{{ optional($settings->where('attribut','=','zahlungserinnerung_tage_vorher')->first())->wert ?? 7 }}">
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label" for="zahlungserinnerung_betreff">Betreff</label>
            <div class="col-md-5">
                <input id="zahlungserinnerung_betreff" name="zahlungserinnerung_betreff" type="text" class="form-control input-md" value="{{ optional($settings->where('attribut','=','zahlungserinnerung_betreff')->first())->wert }}">
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label" for="zahlungserinnerung_text">Text</label>
            <div class="col-md-5">
                <textarea id="zahlungserinnerung_text" name="zahlungserinnerung_text" rows="6" class="form-control">{{ optional($settings->where('attribut','=','zahlungserinnerung_text')->first())->wert }}</textarea>
            </div>
        </div>
    </x-form.section>

    <x-form.actions>
        <button style="cursor:pointer" type="submit" class="vw-btn vw-btn-primary">Einstellungen speichern</button>
        <a class="vw-btn vw-btn-ghost" href="{{ route('billing') }}">Abbrechen</a>
    </x-form.actions>
</form>
@endsection
