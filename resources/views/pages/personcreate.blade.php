@extends('layouts.app')

@section('heading', 'Person anlegen')
@section('subheading', 'Kontaktperson zu einem Mitglied hinzufügen')

@push('headscript')
<script>
function kennungToggle(){
    if($('#kennungstoggle').prop('checked') == true){
        $('#kennungstyp').val("banf");
    }else{
        $('#kennungstyp').val("referenz");
    }
}
</script>
<script src="{{ asset('js/updateForm.js')}}"></script>
@endpush

@section('content')
<form class="form-horizontal vw-form" method="POST" action="{{ action([\App\Http\Controllers\PersonController::class, 'doCreate']) }}">
    @csrf
    <input type="hidden" name="member_id" value="{{ $memberID }}">

    <x-form.section title="Personentyp" :collapsible="false">
        <div class="form-group">
            <label class="col-md-4 control-label" for="type">Personentyp</label>
            <div class="col-md-5">
                <select id="type" name="type" class="form-control" onchange="updateTypeSelect()">
                    <option value="a">Mailempfänger</option>
                    <option value="b">Rechnungsempfänger</option>
                    <option value="c">Regulierer</option>
                </select>
            </div>
        </div>
    </x-form.section>

    <x-form.section title="Kontaktdaten">
                                <div class="form-group">
                                    <label class="col-sm-3 control-label" for="anrede">Anrede</label>
                                    <div class="col-sm-3">
                                        <select id="anrede" name="anrede" class="form-control" required="required">
                                            <option value="Herr">Herr</option>
                                            <option value="Frau">Frau</option>
                                        </select>
                                    </div>
                                </div>
								
	                            <!-- Text input-->
	                            <div class="form-group">
	                                <label class="col-md-4 control-label" for="titel">Titel</label>
	                                <div class="col-md-5">
	                                    <input id="titel" name="titel" type="text" placeholder="optional" class="form-control input-md">

	                                </div>
	                            </div>

                                <!-- Text input-->
                                <div class="form-group">
                                    <label class="col-md-4 control-label" for="vorname">Vorname</label>
                                    <div class="col-md-5">
                                        <input id="vorname" name="vorname" type="text" placeholder="" class="form-control input-md" required="required">

                                    </div>
                                </div>

                                <!-- Text input-->
                                <div class="form-group">
                                    <label class="col-md-4 control-label" for="nachname">Nachname</label>
                                    <div class="col-md-5">
                                        <input id="nachname" name="nachname" type="text" placeholder="" class="form-control input-md" required="required">

                                    </div>
                                </div>

                                <!-- Text input-->
                                <div class="form-group">
                                    <label class="col-md-4 control-label" for="funktion">Funktion im Unternehmen</label>
                                    <div class="col-md-5">
                                        <input id="funktion" name="funktion" type="text" placeholder="" class="form-control input-md" required="required">

                                    </div>
                                </div>

                                <!-- Text input-->
                                <div class="form-group">
                                    <label class="col-md-4 control-label" for="strasse">Strasse/Hausnr</label>
                                    <div class="col-md-5">
                                        <input id="strasse" name="strasse" type="text" placeholder="" class="form-control input-md" required="required">

                                    </div>
                                </div>

                                <!-- Text input-->
                                <div class="form-group">
                                    <label class="col-md-4 control-label" for="plz">Postleitzahl</label>
                                    <div class="col-md-2">
                                        <input id="plz" name="plz" type="text" placeholder="" class="form-control input-md" required="required">

                                    </div>
                                </div>

                                <!-- Text input-->
                                <div class="form-group">
                                    <label class="col-md-4 control-label" for="ort">Ort</label>
                                    <div class="col-md-4">
                                        <input id="ort" name="ort" type="text" placeholder="" class="form-control input-md" required="required">

                                    </div>
                                </div>

                                <!-- Text input-->
                                <div class="form-group">
                                    <label class="col-md-4 control-label" for="tel">Telefon</label>
                                    <div class="col-md-4">
                                        <input id="tel" name="tel" type="text" placeholder="optional" class="form-control input-md">

                                    </div>
                                </div>

                                <!-- Text input-->
                                <div class="form-group">
                                    <label class="col-md-4 control-label" for="mobil">Mobil</label>
                                    <div class="col-md-4">
                                        <input id="mobil" name="mobil" type="text" placeholder="optional" class="form-control input-md">

                                    </div>
                                </div>

                                <!-- Text input-->
                                <div class="form-group">
                                    <label class="col-md-4 control-label" for="email">Email</label>
                                    <div class="col-md-4">
                                        <input id="email" name="email" type="email" placeholder="" class="form-control input-md" required="required">

                                    </div>
                                </div>

    </x-form.section>

    <x-form.section title="Rechnungsangaben" description="Nur relevant für Rechnungsempfänger und Regulierer." tip="Kennzeichen-Typ steuert Banf vs. Referenz.">
        <div class="form-group" id="optRechnung">
            <label class="col-md-4 control-label" for="extFirma">externe Rechnungsfirma</label>
            <div class="col-md-4">
                <input id="extFirma" name="extFirma" type="text" placeholder="optional" class="form-control input-md">
            </div>
            <label class="col-md-4 control-label" for="kostenstelle">Rechnungsstelle / Kostenstelle</label>
            <div class="col-md-4">
                <input id="kostenstelle" name="kostenstelle" type="text" placeholder="optional" class="form-control input-md">
            </div>
            <label class="control-label" for="rechnungskennung">Rechnungskennzeichen</label>
            <input type="text" name="rechnungskennung" id="rechnungskennung" class="form-control input-md">
            <input type="hidden" name="kennungstyp" id="kennungstyp">
            <div class="mt-3">
                <span class="mr-2 text-sm text-slate-600">vom Typ:</span>
                <input type="checkbox" onchange="kennungToggle()" data-toggle="toggle" name="kennungstoggle" id="kennungstoggle" data-on="BANF&nbsp;Nummer" data-off="Referenz/Kassenzeichen">
            </div>
        </div>
    </x-form.section>

    <x-form.actions>
        <button style="cursor:pointer" type="submit" class="vw-btn vw-btn-primary">Person anlegen</button>
        <a class="vw-btn vw-btn-ghost" href="{{ route('members') }}">Abbrechen</a>
    </x-form.actions>
</form>
@endsection

