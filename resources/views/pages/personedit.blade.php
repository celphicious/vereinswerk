@extends('layouts.app')

  @push('headscript')
  <!-- Scripts -->
  <script>		
		function kennungToggle(){
		    if($('#kennungstoggle').prop('checked') == true){
		        $('#kennungstyp').val("banf");
		    }else{
		        $('#kennungstyp').val("referenz");
		       
		    }
		}
		
		function invoiceToggle(){
		    if($('#einvoice_toggle').prop('checked') == true){
				console.log("digital");
		        $('#einvoice_set').val("1");
				$('#optAnalog').hide();
				$('#optEinvoice').show();
		    }else{
				console.log("analog");
		        $('#einvoice_set').val("0");
				$('#optAnalog').show();
				$('#optEinvoice').hide();
		    }
		}
		
		function kennzeichenToggle(){
		    if($('#kennzeichen_toggle').prop('checked') == true){
				console.log("aktiv");
		        $('#kennzeichen').val("1");
				$('#optKennzeichen').show();
		    }else{
				console.log("nicht gesetzt");
		        $('#kennzeichen').val("0");
				$('#optKennzeichen').hide();
		    }
		}
		
		$(document).ready(function() {
			@if($person->kennungstyp == 'banf')
				$('#kennungstoggle').bootstrapToggle('on');
			@else 
				$('#kennungstoggle').bootstrapToggle('off');
			@endif
								
			@if($person->einvoice_set == true)
				$('#einvoice_toggle').bootstrapToggle('on');
				$('#optAnalog').hide();
				$('#optEinvoice').show();
			@else 
				$('#einvoice_toggle').bootstrapToggle('off');
				$('#optAnalog').show();
				$('#optEinvoice').hide();
			@endif
				
			@if($person->kennungstyp == NULL)
				$('#optKennzeichen').hide();
				$('#kennzeichen_toggle').bootstrapToggle('off');
		        $('#kennzeichen').val("0");
			@else
				$('#optKennzeichen').show();
				$('#kennzeichen_toggle').bootstrapToggle('on');
		        $('#kennzeichen').val("1");
			@endif
		});
		
  </script>
  <script src="{{ asset('js/updateForm.js')}}"></script>

  @endpush

@section('heading', 'Person bearbeiten')
@section('subheading', 'Kontaktperson aktualisieren')

@section('content')
<form class="form-horizontal vw-form" method="POST" action="{{ action([\App\Http\Controllers\PersonController::class, 'doEdit'],['id'=>$person->id]) }}">
    @csrf
    <input type="hidden" name="user_id" value="{{ $person->id }}">

    <x-form.section title="Personentyp" :collapsible="false">
        @if($person->type!='f')
            <div class="form-group">
                <label class="col-md-4 control-label" for="type">Personentyp</label>
                <div class="col-md-5">
                    <select id="type" name="type" class="form-control" onchange="updateTypeSelect()">
                        <option value="a" @if($person->type=='a') selected @endif>Mailempfänger</option>
                        <option value="b" @if($person->type=='b') selected @endif>Rechnungsempfänger</option>
                        <option value="c" @if($person->type=='c') selected @endif>Regulierer</option>
                    </select>
                </div>
            </div>
        @else
            <p class="mb-0 text-sm text-slate-600">Es muss einen Hauptkontakt pro Unternehmen geben – dieser kann nicht gelöscht werden.</p>
            <input type="hidden" name="type" value="f">
        @endif
    </x-form.section>

    <x-form.section title="Kontaktdaten">
	                    <div class="form-group">
	                        <label class="col-sm-3 control-label" for="anrede">Anrede</label>
	                        <div class="col-sm-3">
	                            <select id="anrede" name="anrede" class="form-control" required="required">
	                                <option value="Herr" @if($person->anrede=="Herr") selected @endif>Herr</option>
	                                <option value="Frau" @if($person->anrede=="Frau") selected @endif>Frau</option>
	                            </select>
	                        </div>
	                    </div>
						
                        <!-- Text input-->
                        <div class="form-group">
                            <label class="col-md-4 control-label" for="titel">Titel</label>
                            <div class="col-md-5">
                                <input id="titel" name="titel" type="text" placeholder="optional" class="form-control input-md" value="{{ $person->titel }}">

                            </div>
                        </div>

	                    <!-- Text input-->
	                    <div class="form-group">
	                        <label class="col-md-4 control-label" for="vorname">Vorname</label>
	                        <div class="col-md-5">
	                            <input id="vorname" name="vorname" type="text" placeholder="" class="form-control input-md" required="required"  value="{{ $person->vorname }}">

	                        </div>
	                    </div>

	                    <!-- Text input-->
	                    <div class="form-group">
	                        <label class="col-md-4 control-label" for="nachname">Nachname</label>
	                        <div class="col-md-5">
	                            <input id="nachname" name="nachname" type="text" placeholder="" class="form-control input-md" required="required" value="{{ $person->nachname }}">

	                        </div>
	                    </div>

	                    <!-- Text input-->
	                    <div class="form-group">
	                        <label class="col-md-4 control-label" for="funktion">Funktion im Unternehmen</label>
	                        <div class="col-md-5">
	                            <input id="funktion" name="funktion" type="text" placeholder="" class="form-control input-md" required="required"  value="{{ $person->funktion }}">

	                        </div>
	                    </div>

	                    <!-- Text input-->
	                    <div class="form-group">
	                        <label class="col-md-4 control-label" for="strasse">Strasse/Hausnr</label>
	                        <div class="col-md-5">
	                            <input id="strasse" name="strasse" type="text" placeholder="" class="form-control input-md" required="required"  value="{{ $person->strasse }}">

	                        </div>
	                    </div>

	                    <!-- Text input-->
	                    <div class="form-group">
	                        <label class="col-md-4 control-label" for="plz">Postleitzahl</label>
	                        <div class="col-md-2">
	                            <input id="plz" name="plz" type="text" placeholder="" class="form-control input-md" required="required"  value="{{ $person->plz }}">

	                        </div>
	                    </div>

	                    <!-- Text input-->
	                    <div class="form-group">
	                        <label class="col-md-4 control-label" for="ort">Ort</label>
	                        <div class="col-md-4">
	                            <input id="ort" name="ort" type="text" placeholder="" class="form-control input-md" required="required"  value="{{ $person->ort }}">

	                        </div>
	                    </div>

	                    <!-- Text input-->
	                    <div class="form-group">
	                        <label class="col-md-4 control-label" for="tel">Telefon</label>
	                        <div class="col-md-4">
	                            <input id="tel" name="tel" type="text" placeholder="optional" class="form-control input-md"  value="{{ $person->tel }}">

	                        </div>
	                    </div>

	                    <!-- Text input-->
	                    <div class="form-group">
	                        <label class="col-md-4 control-label" for="mobil">Mobil</label>
	                        <div class="col-md-4">
	                            <input id="mobil" name="mobil" type="text" placeholder="optional" class="form-control input-md"  value="{{ $person->mobil }}">

	                        </div>
	                    </div>

	                    <!-- Text input-->
	                    <div class="form-group">
	                        <label class="col-md-4 control-label" for="email">Email</label>
	                        <div class="col-md-4">
	                            <input id="email" name="email" type="email" placeholder="" class="form-control input-md" required="required"  value="{{ $person->email }}">

	                        </div>
	                    </div>

    </x-form.section>

    <x-form.section title="Rechnungsangaben" tip="E-Invoice und Kennzeichen gelten für Rechnungsempfänger/Regulierer.">
	                        <div class="form-group" id="optRechnung">
								
			                    <div class="form-group">
			                        <label class="col-md-4 control-label" for="einvoice_toggle">E-Invoice (spezielles Format)</label>
			                        <div class="col-md-4">
			                            <input type="checkbox" class="kennungsToggle"  onchange="invoiceToggle()" data-toggle="toggle" name="einvoice_toggle" id="einvoice_toggle" data-on="E-Invoicing" data-off="analoge&nbsp;Rechnung">

			                        </div>
			                    </div>
									
								
								<div class="form-group" id="optAnalog">
			                        <div class="form-group">
										<label class="col-md-4 control-label" for="extFirma">externe Rechnungsfirma</label>
				                        <div class="col-md-4">
				                            <input id="extFirma" name="extFirma" type="text" placeholder="optional" class="form-control input-md"  value="{{ $person->extFirma }}">
				                        </div>
									</div>
								
			                        <div class="form-group">
				                        <label class="col-md-4 control-label" for="kostenstelle">Rechnungsstelle / Kostenstelle</label>
				                        <div class="col-md-4">
				                            <input id="kostenstelle" name="kostenstelle" type="text" placeholder="optional" class="form-control input-md"  value="{{ $person->kostenstelle }}">
				                        </div>
									</div>
								</div>
								
								<div class="form-group" id="optEinvoice">
									<input type="hidden" name="einvoice_set" id="einvoice_set" value="{{ $person->einvoice_set }}">
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="einvoice1">E-Invoice Zeile 1:</label>
				                        <div class="col-md-5">
				                            <input id="einvoice1" name="einvoice1" type="text" placeholder="" class="form-control input-md" value="{{ $person->einvoice1 }}">

				                        </div>
				                    </div>
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="einvoice2">E-Invoice Zeile 2:</label>
				                        <div class="col-md-5">
				                            <input id="einvoice2" name="einvoice2" type="text" placeholder="" class="form-control input-md" value="{{ $person->einvoice2 }}">

				                        </div>
				                    </div>
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="einvoice3">E-Invoice Zeile 3:</label>
				                        <div class="col-md-5">
				                            <input id="einvoice3" name="einvoice3" type="text" placeholder="" class="form-control input-md" value="{{ $person->einvoice3 }}">

				                        </div>
				                    </div>
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="einvoice4">E-Invoice Zeile 4:</label>
				                        <div class="col-md-5">
				                            <input id="einvoice4" name="einvoice4" type="text" placeholder="" class="form-control input-md" value="{{ $person->einvoice4 }}">

				                        </div>
				                    </div>
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="einvoice5">E-Invoice Zeile 5:</label>
				                        <div class="col-md-5">
				                            <input id="einvoice5" name="einvoice5" type="text" placeholder="" class="form-control input-md" value="{{ $person->einvoice5 }}">

				                        </div>
				                    </div>
				                    <div class="form-group">
				                        <label class="col-md-4 control-label" for="einvoice6">E-Invoice Zeile 6:</label>
				                        <div class="col-md-5">
				                            <input id="einvoice6" name="einvoice6" type="text" placeholder="" class="form-control input-md" value="{{ $person->einvoice6 }}">

				                        </div>
				                    </div>
				                    
								</div>
								
								
			                    <div class="form-group">
			                        <label class="col-md-12 control-label" for="kennzeichen_toggle">explizites Rechnungskennzeichen</label>
									<div class="row col-md-12">
				                        <div class="col-sm-2">
				                            <input type="checkbox" class="kennzeichenToggle"  onchange="kennzeichenToggle()" data-toggle="toggle" name="kennzeichen_toggle" id="kennzeichen_toggle" data-on="aktiv:" data-off="nicht&nbsp;gesetzt"><input type="hidden" name="kennzeichen" id="kennzeichen" value="">
										</div>
								
										<div class="col-md-8" id="optKennzeichen">
											<input size=25 type="text" name="rechnungskennung" id="rechnungskennung" value="{{ $person->rechnungskennung }}"><input type="hidden" name="kennungstyp" id="kennungstyp" value="{{ $person->kennungstyp }}">

											&nbsp;vom Typ: 
											<input type="checkbox" class="kennungsToggle" onchange="kennungToggle()" data-toggle="toggle" name="kennungstoggle" id="kennungstoggle" data-on="BANF&nbsp;Nummer" data-off="Referenz/Kassenzeichen">
										</div>
									</div>
								</div>
	                        </div>
    </x-form.section>

    <x-form.actions>
        <button style="cursor:pointer" type="submit" class="vw-btn vw-btn-primary">Person aktualisieren</button>
        <a class="vw-btn vw-btn-ghost" href="{{ route('members') }}">Abbrechen</a>
        @if($person->type !== 'f')
            <a class="vw-btn vw-btn-danger" href="{{ action([\App\Http\Controllers\PersonController::class, 'delete'],['id'=>$person->id]) }}">Löschen</a>
        @endif
    </x-form.actions>
</form>
@endsection
