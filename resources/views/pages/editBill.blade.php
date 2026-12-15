        @extends('layouts.app')

@section('heading', 'Rechnung bearbeiten')
@section('subheading', 'Inhalte, Status und PDF-Versionen')

@section('actions')
    <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('billing') }}">Zur Rechnungsübersicht</a>
@endsection

@push('headscript')
		<script type="text/javascript" src="/js/bootstrap-datepicker.de.js" charset="UTF-8"></script>

			<script>
				var itemCount = {{ count($bill->items) }};
				
				var eintrittsDate = new Date("{{ optional($bill->payMember)->eintritt }}");

				$(document).ready(function() {					
					
					changeSums();
					
			        $('#optRespectEintritt').hide();
					
					
					$('#sollkonto').selectpicker('val', @json($bill->sollkonto !== null && $bill->sollkonto !== '' ? (string) $bill->sollkonto : ''));
					$('#habenkonto').selectpicker('val', @json($bill->habenkonto !== null && $bill->habenkonto !== '' ? (string) $bill->habenkonto : ''));
					$('#kostenstelle').selectpicker('val', @json($bill->kostenstelle !== null && $bill->kostenstelle !== '' ? (string) $bill->kostenstelle : ''));
					
					
					$('.confirmation').on('click', function () {
					        return confirm('ACHTUNG!!\n\nDieser Kreditor-Beleg wird archiviert (Soft-Delete) und bleibt für GoBD nachvollziehbar.');
					    });	
			
					$('.my_date').datepicker({
					    format: 'dd.mm.yyyy',
						language: 'de',
						templates: {
									    leftArrow: '<i class="fa fa-long-arrow-left"></i>',
									    rightArrow: '<i class="fa fa-long-arrow-right"></i>'
									},
						todayHighlight: true,
						autoclose: true					
					});
					
					$('#datepickerNewDate').datepicker({
					    format: 'dd.mm.yyyy',
						language: 'de',
						templates: {
									    leftArrow: '<i class="fa fa-long-arrow-left"></i>',
									    rightArrow: '<i class="fa fa-long-arrow-right"></i>'
									},
						todayHighlight: true,
						autoclose: true					
					});
		    
					$('#datepickerNewDate').datepicker('setDate', new Date("{{ $bill->rechnungsdatumintern }}"));
					$('#datepickerNewDateFaellig').datepicker('setDate', new Date("{{ $bill->faelligdatum }}"));
					
			
					$('#datetoggle').change(function() {
						if($(this).prop('checked') == true ){
							$('#datepickerNewDate').prop("disabled",false);
						}else{
							$('#datepickerNewDate').prop("disabled",true);
						}
					})
					
					$('#showItems').hide();
					
					$('#itemstoggle').change(function() {
						if($(this).prop('checked') == true ){
							$('#showItems').show();
						}else{
							$('#showItems').hide();
						}
					})
					
					$('#taxtoggle').change(function() {
						if($(this).prop('checked') == true ){
							$('#steuer').prop('disabled',false);
						}else{
							$('#steuer').prop('disabled',true);
						}
					})
					
					$("#addBillItem").click(function(e){
						console.log(itemCount);
						$('#showItems').append("<div class='itemRow'><input id='billItemName'  size='30' name='billItemName["+itemCount+"]' type='text' value=''>&nbsp;<input id='billItemAmount' onchange='changeSums();' size='4' class='changesSum' name='billItemAmount["+itemCount+"]' type='text' value=''>&nbsp;<input type='text' size='10' id='billItemPrice' onchange='changeSums();'  class='changesSum' name='billItemPrice["+itemCount+"]' value=''>&nbsp;<input type='text' id='billItemSum' size='13' name='billItemSum["+itemCount+"]' value=''>&nbsp;<a class='vw-btn vw-btn-ghost !py-1 !px-2 removeBillItem' id='removeBillItem["+itemCount+"]' style='cursor:pointer'><i class='fas fa-minus-circle'></i></a><br><br><div>");
						itemCount++;
						var sum = 0;
						for(i = 0; i < itemCount; i++){
							sum += $('#billItemSum['+i+']').val();
						}
						$('#itemWholeSum').html(sum);
					});
		
					$("#showItems").on('click', '.removeBillItem', function() {
						console.log("removing billitem");
						console.log("this index: "+$(".itemRow").index($(this).closest(".itemRow")));
						var startIdx = $(".itemRow").index($(this).closest(".itemRow"));
						for(i = startIdx; i < itemCount; i++){
							$("[name='billItemName["+i+"]']").attr('name',"billItemName["+(i-1)+"]");
							$("[name='billItemAmount["+i+"]']").attr('name',"billItemAmount["+(i-1)+"]");
							$("[name='billItemPrice["+i+"]']").attr('name',"billItemPrice["+(i-1)+"]");
							$("[name='billItemSum["+i+"]']").attr('name',"billItemSum["+(i-1)+"]");
						}
						itemCount--;
						$(this).closest('div').remove();
					});		
			
				});				
				
				function parseDate(input, format) {
				  format = format || 'yyyy-mm-dd'; // default format
				  var parts = input.match(/(\d+)/g), 
				      i = 0, fmt = {};
				  // extract date-part indexes from the format
				  format.replace(/(yyyy|dd|mm)/g, function(part) { fmt[part] = i++; });

				  return new Date(parts[fmt['yyyy']], parts[fmt['mm']]-1, parts[fmt['dd']]);
				}
				
				function DateCheck(){
					var parsedPick = parseDate($('#datepickerNewDate').val(),'dd.mm.yyyy');
					//console.log("picked Date: "+parsedPick);
					//console.log("eintritt: "+eintrittsDate);
					if(parsedPick < eintrittsDate ){
				        $('#optRespectEintritt').show();
				    }else{
				        $('#optRespectEintritt').hide();
				    }
				}
				
				function DateToggle(){
				    if($('#datetoggle').prop('checked') == true){
				        $('#newDate').val("true");
						DateCheck();
				    }else{
				        $('#newDate').val("false");
				        $('#optRespectEintritt').hide();
				    }
				}
				
				function ItemsToggle(){
				    if($('#itemstoggle').prop('checked') == true){
				        $('#newItems').val("true");
				    }else{
				        $('#newItems').val("false");
				    }
				}
				
				function TaxToggle(){
				    if($('#taxtoggle').prop('checked') == true){
				        $('#newTax').val("true");
				    }else{
				        $('#newTax').val("false");
				    }
				}
				
				function changeSums(){
						var sum = 0.0;
						var price=0.0;
						var quant=0;
						console.log("\nNeue Änderung an Input");
						for(i = 0; i < itemCount; i++){
							console.log("i is now:"+i+" and itemCount is:"+itemCount);
							price = parseFloat($('input[name="billItemPrice['+i+']"]').val());
							quant = parseInt($('input[name="billItemAmount['+i+']"]').val());
							console.log("price: "+price+"quant:"+quant);
				
							$('input[name="billItemSum['+i+']"]').val(price*quant);
							sum += parseFloat($('input[name="billItemSum['+i+']"]').val());
							console.log("teilsumme: "+(price*quant));
						}
						$('#itemWholeSum').html(sum);
		
				}
			</script>
		@endpush

@section('content')
<div class="vw-form space-y-4">
    <x-form.section title="Übersicht" :collapsible="false">
        <div class="vw-detail-grid">
            <div class="vw-detail-row">
                <div class="vw-detail-label">Rechnungstyp</div>
                <div class="vw-detail-value">
                    @switch($bill->rechnungstyp)
                        @case('a')
                            Beitragsrechnung ganzjährig
                            @break
                        @case('b')
                            Beitragsrechnung unterjährig
                            @break
                        @case('c')
                            Debitor-Rechnung
                            @break
                        @case('d')
                            Kreditor-Rechnung
                            @break
                        @case('s')
                            Stornorechnung
                            @break
                    @endswitch
                    @if($bill->isStorniert())
                        <span class="badge badge-warning">storniert</span>
                        @if($bill->storniertBy)
                            → <a href="{{ url('/editBill/'.$bill->storniertBy->id) }}">{{ $bill->storniertBy->rechnungszeichen }}</a>
                        @endif
                    @endif
                    @if($bill->isStorno() && $bill->stornoOf)
                        <span class="badge badge-info">Storno zu</span>
                        <a href="{{ url('/editBill/'.$bill->stornoOf->id) }}">{{ $bill->stornoOf->rechnungszeichen }}</a>
                    @endif
                </div>
            </div>
            <div class="vw-detail-row">
                <div class="vw-detail-label">Laufende Nummer</div>
                <div class="vw-detail-value">
                    {{ $bill->lfdNr }}
                    @switch($bill->rechnungstyp)
                        @case('a')
                            (für Mitgliedsbeiträge {{ $bill->beitragsjahr }})
                            @break
                        @case('b')
                            (für Mitgliedsbeiträge {{ $bill->beitragsjahr }})
                            @break
                        @case('c')
                            (für Debitor-Rechnungen {{ $bill->beitragsjahr }})
                            @break
                        @case('d')
                            (für Kreditor-Rechnungen {{ $bill->beitragsjahr }})
                            @break
                    @endswitch
                </div>
            </div>
            @if($bill->rechnungstyp != 'd')
            <div class="vw-detail-row">
                <div class="vw-detail-label">Rechnungsdatum</div>
                <div class="vw-detail-value">{{ Carbon\Carbon::parse($bill->rechnungsdatumintern)->format('d.m.Y') }}</div>
            </div>
            @endif
            @if($bill->rechnungstyp == 'a' || $bill->rechnungstyp == 'b')
            <div class="vw-detail-row">
                <div class="vw-detail-label">Beitragsjahr</div>
                <div class="vw-detail-value">{{ $bill->beitragsjahr }}</div>
            </div>
            @endif
            <div class="vw-detail-row">
                <div class="vw-detail-label">Rechnung @if($bill->rechnungstyp == 'd') von @else für @endif</div>
                <div class="vw-detail-value">
                    {{ $bill->payMember->display_name }}
                </div>
            </div>
            <div class="vw-detail-row">
                <div class="vw-detail-label">@if($bill->rechnungstyp == 'd') Erfasst @else Erstellt @endif von/am</div>
                <div class="vw-detail-value">{{ \App\User::find($bill->creator)->name }} // {{ Carbon\Carbon::parse($bill->rechnungsdatum)->format('d.m.Y') }}</div>
            </div>
            <div class="vw-detail-row">
                <div class="vw-detail-label">Zuletzt geändert am</div>
                <div class="vw-detail-value">{{ Carbon\Carbon::parse($bill->updated_at)->format('d.m.Y') }}</div>
            </div>
        </div>
    </x-form.section>

    @if(in_array($bill->rechnungstyp, ['a', 'b', 'c', 's'], true))
    <x-form.section title="Zahlungsstatus" :collapsible="false">
        <div class="vw-detail-grid">
            <div class="vw-detail-row">
                <div class="vw-detail-label">Status</div>
                <div class="vw-detail-value">
                    @if($bill->bezahlt)
                        <span class="badge badge-success">bezahlt</span>
                        @if(!empty($bill->bezahlt_am))
                            am {{ \Carbon\Carbon::parse($bill->bezahlt_am)->format('d.m.Y') }}
                        @endif
                    @else
                        <span class="badge badge-warning">offen</span>
                        @if($bill->isOverdue())
                            – {{ $bill->daysOverdue() }} Tage überfällig
                        @endif
                    @endif
                </div>
            </div>
            <div class="vw-detail-row">
                <div class="vw-detail-label">Mahnstufe</div>
                <div class="vw-detail-value">
                    {{ \App\Bill::mahnstufeLabel($bill->mahnstufe) }}
                    @if(!empty($bill->letzte_mahnung_am))
                        (zuletzt {{ \Carbon\Carbon::parse($bill->letzte_mahnung_am)->format('d.m.Y') }})
                    @endif
                </div>
            </div>
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            <form method="POST" action="{{ route('markBillPaid', $bill->id) }}">
                @csrf
                <input type="hidden" name="paid" value="{{ $bill->bezahlt ? '0' : '1' }}">
                <button type="submit" class="vw-btn vw-btn-primary !py-2 !text-sm">
                    {{ $bill->bezahlt ? 'Als unbezahlt markieren' : 'Als bezahlt markieren' }}
                </button>
            </form>
            <a class="vw-btn vw-btn-ghost !py-2 !text-sm" href="{{ route('openItems') }}">Zu den offenen Posten</a>
        </div>
    </x-form.section>
    @endif

    @if(in_array($bill->rechnungstyp, ['a', 'b', 'c'], true))
    <x-form.section
        title="Rechnung neu erzeugen"
        description="Hiermit kann die vorhandene Rechnung anhand der in der Datenbank hinterlegten Daten neu generiert werden, falls Fehler in den Stammdaten waren. Die Rechnungsnummer bleibt gleich. Falls nicht anders angegeben, wird das Rechnungsdatum ebenso beibehalten."
    >
        <form class="form-horizontal vw-form" method="POST" action="{{ action([\App\Http\Controllers\BillingController::class, 'rebuildBill']) }}">
            @csrf

            <input type="checkbox" class="NewTaxToggle" onchange="TaxToggle()" data-toggle="toggle" name="taxtoggle" id="taxtoggle" data-on="Steuersatz ändern" data-off="Steuersatz beibehalten" data-width="150px"><input type="hidden" name="newTax" id="newTax" value="false">&nbsp;&nbsp;&nbsp;<input id="steuer" disabled="true" class="col-sm-1" name="steuer" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $bill->steuersatz }}">&nbsp;%<br><br>

            @if($bill->rechnungstyp == 'c')
            <input type="checkbox" class="NewItemsToggle" onchange="ItemsToggle()" data-toggle="toggle" name="itemstoggle" id="itemstoggle" data-on="Rechnungsposten ändern" data-off="Rechnungsposten beibehalten"><input type="hidden" name="newItems" id="newItems" value="false"><br><br>
            <div id="showItems">
                <a class="vw-btn vw-btn-primary !py-2 !text-sm" id="addBillItem" style="cursor:pointer"><i class="fas fa-plus-circle"></i>&nbsp;Posten hinzufügen</a><br><br>
                @foreach($bill->items as $billItem)
                <div class="itemRow"><input id="billItemName" size="30" name="billItemName[{{ $loop->index }}]" type="text" value="{{ $billItem->itemName }}">&nbsp;<input id="billItemAmount" onchange="changeSums();" size="4" class="changesSum" name="billItemAmount[{{ $loop->index }}]" type="text" value="{{ $billItem->itemAmount }}">&nbsp;<input type="text" size="10" id="billItemPrice" onchange="changeSums();" class="changesSum" name="billItemPrice[{{ $loop->index }}]" value="{{ number_format($billItem->itemPrice, 2) }}">&nbsp;<input type="text" id="billItemSum" size="13" name="billItemSum[{{ $loop->index }}]" value="{{ number_format($billItem->itemAmount * $billItem->itemPrice, 2) }}">&nbsp;<a class="vw-btn vw-btn-ghost !py-1 !px-2 removeBillItem" id="removeBillItem[{{ $loop->index }}]" style="cursor:pointer"><i class="fas fa-minus-circle"></i></a>
                <br><br></div>
                @endforeach
                <hr>
                <p>&nbsp;&nbsp;&nbsp;&nbsp;Gesamtsumme: <span id="itemWholeSum"></span>&euro;</p>
            </div>

            <hr><br>
            @endif

            <input type="checkbox" class="NewDateToggle" onchange="DateToggle()" data-toggle="toggle" name="datetoggle" id="datetoggle" data-on="Rechnungsdatum ändern" data-off="Rechnungsdatum beibehalten"><input type="hidden" name="newDate" id="newDate" value="false"><input type="hidden" name="billid" id="billid" value="{{ $bill->id }}">
            &nbsp;&nbsp;<input disabled="true" id="datepickerNewDate" name="datepickerNewDate" onchange="DateCheck()">&nbsp;&nbsp;
            <button type="submit" class="vw-btn vw-btn-primary" style="cursor:pointer" @if(!$bill->canBeEdited()) disabled @endif>Neu erzeugen</button>
            @if(!$bill->canBeEdited())
                <p class="mt-3 text-red-600">Diese Rechnung ist finalisiert/storniert und darf nicht mehr verändert werden. Korrekturen nur über Stornorechnung.</p>
            @endif
        </form>
        <div id="optRespectEintritt" name="optRespectEintritt">
            <p><b>Achtung, die Rechnung kann nicht auf ein Datum vor dem Eintritt des Mitglieds geändert werden, ändern Sie vorher das Eintrittsdatum des Mitglieds!</b></p>
        </div>
    </x-form.section>

    <x-form.section title="PDF" description="Rechnungs-PDF ersetzen oder frühere Versionen einsehen (GoBD).">
        <form class="form-horizontal vw-form" method="POST" action="{{ action([\App\Http\Controllers\BillingController::class, 'uploadBill']) }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="billid" id="billid" value="{{ $bill->id }}">
            <div class="form-group">
                <label class="control-label" for="pdfupload">PDF-Datei</label>
                <input id="pdfupload" name="pdfupload" class="input-file" type="file">
            </div>
            <button type="submit" class="vw-btn vw-btn-primary" style="cursor:pointer" @if(!$bill->canBeEdited()) disabled @endif>Hochladen</button>
        </form>
        @if(!empty($pdfVersions))
            <p class="mt-4 text-sm text-slate-500">PDF-Versionen (GoBD):</p>
            <ul class="mt-2 list-disc pl-5">
                @foreach($pdfVersions as $version)
                    <li><a href="{{ url('/loadBill/'.$version) }}" target="_blank">{{ $version }}</a></li>
                @endforeach
            </ul>
        @endif
    </x-form.section>
    @endif

    @if($bill->rechnungstyp != 'a' && $bill->rechnungstyp != 'b')
    <x-form.section title="Rechnungs-/Buchungsdaten">
        <form class="form-horizontal vw-form" method="POST" action="{{ action([\App\Http\Controllers\BillingController::class, 'doEditBillData']) }}">
            @csrf
            <input type="hidden" name="billid" id="billid" value="{{ $bill->id }}">

            @if($bill->rechnungstyp == 'd')
            <div class="form-group">
                <label class="control-label" for="datepickerNewDate">Rechnungsdatum</label>
                <input id="datepickerNewDate" class="my_date" name="datepickerNewDate">
            </div>

            <div class="form-group">
                <label class="control-label" for="datepickerNewDateFaellig">Fälligkeitsdatum</label>
                <input id="datepickerNewDateFaellig" class="my_date" name="datepickerNewDateFaellig">
            </div>

            <div class="form-group">
                <label class="control-label" for="kassenzeichen">Rechnungsnummer oder Kassenzeichen</label>
                <input id="kassenzeichen" name="kassenzeichen" type="text" placeholder="Referenz ..." class="form-control input-md" value="{{ $bill->rechnungszeichen }}">
            </div>

            <div class="form-group">
                <label class="control-label" for="bruttobetrag">Bruttobetrag</label>
                <input id="bruttobetrag" name="bruttobetrag" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $bill->betrag }}" @if($bill->rechnungstyp != 'd') disabled @endif>
            </div>

            <div class="form-group">
                <label class="control-label" for="steuer">Steuersatz in Prozent</label>
                <input id="steuer" name="steuer" type="text" placeholder="" class="form-control input-md req" required="required" value="{{ $bill->steuersatz }}">
            </div>
            @endif

            @if($bill->rechnungstyp == 'd')
            <div class="form-group">
                <label class="control-label" for="sollkonto">Auswahl Sollkonto (Aufwände)</label>
                <select id="sollkonto" name="sollkonto" class="selectpicker" data-live-search="true" title="— nicht gesetzt —">
                    <option value="">— nicht gesetzt —</option>
                    @foreach($accounts->where('accountType', '=', '6') as $account)
                        <option value="{{ $account->id }}" @selected((string) $bill->sollkonto === (string) $account->id)>{{ $account->accountNumber }} {{ $account->accountName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="control-label" for="habenkonto">Auswahl Habenkonto</label>
                <select id="habenkonto" name="habenkonto" class="selectpicker" data-live-search="true" title="— nicht gesetzt —">
                    <option value="">— nicht gesetzt —</option>
                    @foreach($accounts->where('accountType', '=', '2') as $account)
                        <option value="{{ $account->id }}" @selected((string) $bill->habenkonto === (string) $account->id)>{{ $account->accountNumber }} {{ $account->accountName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="control-label" for="kostenstelle">Auswahl Kostenstelle (Aufwände)</label>
                <select id="kostenstelle" name="kostenstelle" class="selectpicker" data-live-search="true" title="— nicht gesetzt —">
                    <option value="">— nicht gesetzt —</option>
                    @foreach($accounts->where('accountType', '=', '3') as $account)
                        <option value="{{ $account->id }}" @selected((string) $bill->kostenstelle === (string) $account->id)>{{ $account->accountName }}</option>
                    @endforeach
                </select>
            </div>
            @else
            <div class="form-group">
                <label class="control-label" for="sollkonto">Auswahl Sollkonto</label>
                <select id="sollkonto" name="sollkonto" class="selectpicker" data-live-search="true" title="— nicht gesetzt —">
                    <option value="">— nicht gesetzt —</option>
                    @foreach($accounts->where('accountType', '=', '1') as $account)
                        <option value="{{ $account->id }}" @selected((string) $bill->sollkonto === (string) $account->id)>{{ $account->accountNumber }} {{ $account->accountName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="control-label" for="habenkonto">Auswahl Habenkonto (Erlöse)</label>
                <select id="habenkonto" name="habenkonto" class="selectpicker" data-live-search="true" title="— nicht gesetzt —">
                    <option value="">— nicht gesetzt —</option>
                    @foreach($accounts->where('accountType', '=', '4') as $account)
                        <option value="{{ $account->id }}" @selected((string) $bill->habenkonto === (string) $account->id)>{{ $account->accountNumber }} {{ $account->accountName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="control-label" for="kostenstelle">Auswahl Kostenstelle (Erlöse)</label>
                <select id="kostenstelle" name="kostenstelle" class="selectpicker" data-live-search="true" title="— nicht gesetzt —">
                    <option value="">— nicht gesetzt —</option>
                    @foreach($accounts->where('accountType', '=', '5') as $account)
                        <option value="{{ $account->id }}" @selected((string) $bill->kostenstelle === (string) $account->id)>{{ $account->accountName }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <button type="submit" class="vw-btn vw-btn-primary" style="cursor:pointer">
                @if($bill->rechnungstyp == 'd')
                    Rechnungs- und Buchungsdaten ändern
                @else
                    Buchungsdaten ändern
                @endif
            </button>
        </form>
    </x-form.section>
    @endif

    @if($bill->auditLogs->isNotEmpty())
    <x-form.section title="Protokoll" description="Änderungshistorie dieser Rechnung (GoBD).">
        <div class="space-y-4">
            @foreach($bill->auditLogs as $log)
            <div class="rounded-lg border border-slate-200 p-4">
                <div class="vw-detail-grid">
                    <div class="vw-detail-row">
                        <div class="vw-detail-label">Aktion</div>
                        <div class="vw-detail-value">{{ $log->action }}</div>
                    </div>
                    <div class="vw-detail-row">
                        <div class="vw-detail-label">Zeitpunkt</div>
                        <div class="vw-detail-value">{{ optional($log->created_at)->format('d.m.Y H:i:s') }}</div>
                    </div>
                    @if(!empty($log->meta))
                    <div class="vw-detail-row">
                        <div class="vw-detail-label">Details</div>
                        <div class="vw-detail-value">
                            <pre class="mt-1 overflow-x-auto rounded bg-slate-50 p-2 text-xs">{{ json_encode($log->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </x-form.section>
    @endif

    <x-form.actions>
        <a class="vw-btn vw-btn-ghost" href="{{ route('billing') }}">Zurück</a>
        @if($bill->canBeStornoed())
            <form class="d-inline" method="POST" action="{{ route('stornoBill', $bill->id) }}" onsubmit="return confirm('Stornorechnung zu {{ $bill->rechnungszeichen }} erstellen?\n\nEs wird eine eigene Stornorechnung mit negativem Betrag und neuer Nummer erzeugt.');">
                @csrf
                <button type="submit" class="vw-btn vw-btn-primary" style="background:#d97706;box-shadow:none;">Stornorechnung erstellen</button>
            </form>
        @endif
        @if($bill->rechnungstyp == 'd' && !$bill->trashed())
            <a class="vw-btn vw-btn-danger confirmation" href="{{ url('/delBill/'.$bill->id) }}">Kreditor-Beleg archivieren</a>
        @elseif(in_array($bill->rechnungstyp, ['a', 'b', 'c', 's'], true))
            <span class="text-muted text-sm">Ausgangsrechnungen können nicht gelöscht werden (GoBD).</span>
        @endif
    </x-form.actions>
</div>
@endsection
