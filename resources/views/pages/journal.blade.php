@extends('layouts.app')

@section('heading', 'Buchungsjournal')
@section('subheading', 'Buchungen einsehen und exportieren')

@section('actions')
    <div class="flex flex-wrap items-center gap-2">
        <select id="exportFormat" class="vw-input !py-2 !text-sm !w-auto">
            <option value="txt">TXT</option>
            <option value="datev_csv">DATEV CSV</option>
            <option value="lexware_csv">Lexware CSV</option>
            <option value="csv_generic">Excel CSV</option>
        </select>
        <button type="button" id="exportJournal" class="vw-btn vw-btn-primary !py-2 !text-sm" style="cursor:pointer">
            <i data-lucide="download" class="h-4 w-4"></i>
            Export
        </button>
        <button type="button" id="validateJournal" class="vw-btn vw-btn-ghost !py-2 !text-sm" style="cursor:pointer">
            <i data-lucide="clipboard-check" class="h-4 w-4"></i>
            Journal prüfen
        </button>
    </div>
@endsection

@include('partials.datatables-assets')

@push('headstyle')
	<style>
		 .redClass {background-color: rgba(248,131,121,0.3);}
		 .mintClass {background-color: rgba(170,240,209,0.5);}
		 .tealClass {background-color: rgba(0,128,128,0.2);}
	</style>
@endpush

@push('headscript')
				<script type="text/javascript">
		  			
					
				
					// Date range filter
		  			var minDateFilter = Math.floor(Date.now())-2628000000;
		  			var maxDateFilter = Math.floor(Date.now());
					
					function parseDate(input) {
					  var parts = input.match(/(\d+)/g);
					  // note parts[1]-1
					  return new Date(parts[2], parts[1]-1, parts[0]);
					}
					
					$.fn.dataTableExt.afnFiltering.push(
					   function( oSettings, aData, iDataIndex ) {
					        var date = parseDate( aData[2] ).getTime() || 0; // use data for the age column
					        //console.log("date is gerade: "+date);
					        if ( ( minDateFilter ==0 && maxDateFilter ==0 ) ||
					             ( minDateFilter ==0 && date <= maxDateFilter ) ||
					             ( minDateFilter <= date  &&  maxDateFilter ==0 ) ||
					             ( minDateFilter <= date  && date <= maxDateFilter ) )
					        {
					            return true;
					        }
					        return false;
					    }
					);
					
					
					$(function() {				  
						
						$("#exportJournal").click(function(e){
							var format = $('#exportFormat').val();
							window.open("/exportJournal/"+$('#datepicker_from').val()+"/"+$('#datepicker_to').val()+"/"+format);
						});

						$("#validateJournal").click(function() {
							var from = $('#datepicker_from').val();
							var to = $('#datepicker_to').val();
							$('#journalValidationModal').removeClass('hidden');
							$('#journalValidationLoading').removeClass('hidden');
							$('#journalValidationContent').addClass('hidden');

							$.getJSON("{{ url('validateJournal') }}/" + from + "/" + to)
								.done(function(data) {
									renderValidationResults(data);
								})
								.fail(function() {
									renderValidationResults({
										summary: { total_bookings: 0, total_amount: 0, error_count: 1, warning_count: 0, status: 'errors' },
										errors: [{ row: 0, beleg_nr: null, field: 'system', message: 'Prüfung konnte nicht geladen werden.' }],
										warnings: []
									});
								})
								.always(function() {
									$('#journalValidationLoading').addClass('hidden');
									$('#journalValidationContent').removeClass('hidden');
								});
						});

						$('#closeValidationModal, #journalValidationBackdrop').click(function() {
							$('#journalValidationModal').addClass('hidden');
						});

						function renderIssueItem(item, tone) {
							var border = tone === 'error' ? 'border-red-200 bg-red-50 text-red-800' : 'border-yellow-200 bg-yellow-50 text-yellow-800';
							var link = '';
							if (item.edit_url) {
								link = ' <a class="ml-2 underline font-semibold" href="' + item.edit_url + '" target="_blank" rel="noopener">Rechnung öffnen</a>';
							}
							return '<li class="rounded-lg border ' + border + ' px-3 py-2 text-sm">' +
								'Zeile ' + item.row + (item.beleg_nr ? ' · ' + item.beleg_nr : '') + ': ' + item.message + link +
								'</li>';
						}

						function renderValidationResults(data) {
							var summary = data.summary || {};
							var status = summary.status || 'ok';
							var statusBox = $('#validationStatusBox');
							statusBox.removeClass('bg-green-50 border-green-200 text-green-800 bg-yellow-50 border-yellow-200 text-yellow-800 bg-red-50 border-red-200 text-red-800');

							if (status === 'ok') {
								statusBox.addClass('bg-green-50 border-green-200 text-green-800');
								statusBox.html('<strong>Prüfung erfolgreich.</strong> Keine Fehler oder Warnungen im gewählten Zeitraum.');
							} else if (status === 'warnings') {
								statusBox.addClass('bg-yellow-50 border-yellow-200 text-yellow-800');
								statusBox.html('<strong>Prüfung mit Warnungen.</strong> Export möglich, bitte Hinweise prüfen. Fehlende Konten in der Rechnung unter „Buchungsdaten“ setzen.');
							} else {
								statusBox.addClass('bg-red-50 border-red-200 text-red-800');
								statusBox.html('<strong>Prüfung fehlgeschlagen.</strong> Über „Rechnung öffnen“ die Buchungsdaten (Soll/Haben) nachtragen.');
							}

							$('#validationSummaryStats').html(
								'<div><span class="text-slate-500">Buchungen:</span> <strong>' + (summary.total_bookings || 0) + '</strong></div>' +
								'<div><span class="text-slate-500">Summe Beträge:</span> <strong>' + Number(summary.total_amount || 0).toLocaleString('de-DE', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' €</strong></div>' +
								'<div><span class="text-slate-500">Fehler:</span> <strong class="text-red-700">' + (summary.error_count || 0) + '</strong></div>' +
								'<div><span class="text-slate-500">Warnungen:</span> <strong class="text-yellow-700">' + (summary.warning_count || 0) + '</strong></div>'
							);

							$('#validationErrorsList').empty();
							(data.errors || []).forEach(function(item) {
								$('#validationErrorsList').append(renderIssueItem(item, 'error'));
							});
							if (!(data.errors || []).length) {
								$('#validationErrorsSection').addClass('hidden');
							} else {
								$('#validationErrorsSection').removeClass('hidden');
							}

							$('#validationWarningsList').empty();
							(data.warnings || []).forEach(function(item) {
								$('#validationWarningsList').append(renderIssueItem(item, 'warning'));
							});
							if (!(data.warnings || []).length) {
								$('#validationWarningsSection').addClass('hidden');
							} else {
								$('#validationWarningsSection').removeClass('hidden');
							}
						}
						
						console.log("max: "+maxDateFilter);
						console.log("min: "+minDateFilter);
						
						
					  var table = $("#tablebook").DataTable({
						"language": {
						            "url": "css/GermanJournal.json"
						        },
				        processing: true,
				        serverSide: false,
						lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Alle"]],
						dom:            "lBfrtip",
						buttons:        [ {extend: 'colvis',text:"Attributwahl"}, { extend: 'print', text: "<i class='fas fa-print'></i>"}, {extend:'pdf', text:"<i class='far fa-file-pdf'></i>"},{ extend: 'excel', text: "<i class='far fa-file-excel'></i>", exportOptions: { modifier: { order : 'index', page: 'all' , search: 'none'} } },],
				        ajax: "{{ url('listBooks') }}",
				        columns: [
							{data: 'id', name: 'id'},
				            {data: 'kostenstelle', name: 'kostenstelle'},
				            {data: 'belegdatum', name: 'belegdatum'},
				            {data: 'periode', name: 'periode'},
				            {data: 'belegNr', name: 'belegNr'},
				            {data: 'buchungstext', name: 'buchungstext'},
				            {data: 'betrag', name: 'betrag'},
							{data: 'waehrung', name: 'ustidnr'},
							{data: 'sollkonto', name: 'sollkonto'},
							{data: 'habenkonto', name: 'habenkonto'},
				        ],
						"columnDefs": [
									{
						               "render": function (data, type, row) {
										   if (type !== 'display') return data;
										   var id = row.bill_id || row.id;
										   if (!id) return data || '';
										   return '<a href="/editBill/' + id + '" title="Rechnung öffnen">' + (data || '') + '</a>';
						                    },
						                    "targets": [4, 5],
						                },
									{
						               "render": function (data, type, row) {
										   var formDate = new Date(row['belegdatum']);
										   var stringResult = ('0' + formDate.getDate()).slice(-2) + '.'
	+ ('0' + (formDate.getMonth()+1)).slice(-2) + '.'
	+ formDate.getFullYear();
						                        return "<p>"+stringResult+"</p>";
						                    },
						                    "targets": 2,
						                },         

						         ],
								 createdRow: function ( row, data, index ) {
						             if (data.belegNr && data.belegNr.startsWith("ER")) {
				                       $(row).addClass('redClass');
						             }
						             if (data.belegNr && data.belegNr.startsWith("ARMB")) {
				                       $(row).addClass('tealClass');
						             }
						             if (data.belegNr && data.belegNr.startsWith("ARDB")) {
				                       $(row).addClass('mintClass');
						             }
						             if (data.belegNr && data.belegNr.startsWith("ST")) {
				                       $(row).addClass('redClass');
						             }
					           	}
				    });
					
				    
					
				// Setup - add a text input to each footer cell
				    $('#tablebook thead tr').clone(true).appendTo( '#tablebook thead' );
				    $('#tablebook thead tr:eq(1) th').each( function (i) {
				        var title = $(this).text();
				        $(this).html( '<input size="8" type="text" placeholder="..." />' ); /*'+title+'"*/
 
				        $( 'input', this ).on( 'keyup change', function () {
				            if ( table.column(i).search() !== this.value ) {
				                table
				                    .column(i)
				                    .search( this.value )
				                    .draw();
				            }
				        } );
				    } );		
				
					$('#datepicker_to').datepicker({
					    format: 'dd.mm.yyyy',
						language: 'de',
						templates: {
									    leftArrow: '<i class="fa fa-long-arrow-left"></i>',
									    rightArrow: '<i class="fa fa-long-arrow-right"></i>'
									},
						todayHighlight: true,
						autoclose: true,
						onSelect: function(dateText) {
						    maxDateFilter = Date.parse(dateText);
						    table.draw();
						  console.log("drawed to "+maxDateFilter.toString());
						    }
								
					});
					
					$('#datepicker_from').datepicker({
					    format: 'dd.mm.yyyy',
						language: 'de',
						templates: {
									    leftArrow: '<i class="fa fa-long-arrow-left"></i>',
									    rightArrow: '<i class="fa fa-long-arrow-right"></i>'
									},
						todayHighlight: true,
						autoclose: true,
						onSelect: function(dateText) {
						    minDateFilter = Date.parse(dateText);
						    table.draw();
						  console.log("drawed from "+minDateFilter.toString());
						    }
								
					});		
					
					var d = new Date( );
					d.setMonth( d.getMonth( ) - 1 );
					$('#datepicker_from').datepicker('setDate',d);
					$('#datepicker_to').datepicker('setDate',new Date());
					
					$('#datepicker_to').change(function(){
					    maxDateFilter = Date.parse($(this).datepicker('getDate') );
					    table.draw();
					  console.log("drawed to "+maxDateFilter);
					});	 
					
					$('#datepicker_from').change(function(){
					    minDateFilter = Date.parse($(this).datepicker('getDate') );
					    table.draw();
					  console.log("drawed from "+minDateFilter);
					});	  			 

				});

			
				
				</script>

@endpush

@section('content')
<div class="space-y-6">
    <x-ui.list-panel
        title="Buchungsjournal"
        tip="Buchungen nach Zeitraum filtern und als Excel exportieren."
    >
        <div class="mb-4 flex flex-wrap items-end gap-3 px-1" id="date_filter">
            <div>
                <label for="datepicker_from" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Von</label>
                <input size="10" class="date_range_filter my_date date vw-input !py-2" type="text" id="datepicker_from" />
            </div>
            <div>
                <label for="datepicker_to" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Bis</label>
                <input size="10" class="date_range_filter my_date date vw-input !py-2" type="text" id="datepicker_to" />
            </div>
        </div>
        <table name="tablebook" id="tablebook" class="table table-bordered yajra-datatable w-full">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Kostenstelle</th>
                    <th>Belegdatum</th>
                    <th>Periode</th>
                    <th>Belegnr</th>
                    <th>Buchungstext</th>
                    <th>Betrag</th>
                    <th>Währung</th>
                    <th>Sollkonto</th>
                    <th>Habenkonto</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </x-ui.list-panel>

    <div id="journalValidationModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="journalValidationTitle">
        <div id="journalValidationBackdrop" class="absolute inset-0 bg-vw-ink/40"></div>
        <div class="relative flex min-h-full items-center justify-center p-4">
            <div class="w-full max-w-2xl rounded-2xl border border-vw-line bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-vw-line px-5 py-4">
                    <h2 id="journalValidationTitle" class="text-lg font-semibold text-vw-ink">Journal-Prüfung</h2>
                    <button type="button" id="closeValidationModal" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Schließen">&times;</button>
                </div>
                <div class="max-h-[70vh] overflow-y-auto px-5 py-4">
                    <div id="journalValidationLoading" class="hidden py-8 text-center text-sm text-slate-500">Prüfung läuft …</div>
                    <div id="journalValidationContent">
                        <div id="validationStatusBox" class="mb-4 rounded-xl border px-4 py-3 text-sm"></div>
                        <div id="validationSummaryStats" class="mb-5 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4"></div>
                        <div id="validationErrorsSection" class="mb-4">
                            <h3 class="mb-2 text-sm font-semibold text-red-700">Fehler</h3>
                            <ul id="validationErrorsList" class="space-y-2"></ul>
                        </div>
                        <div id="validationWarningsSection">
                            <h3 class="mb-2 text-sm font-semibold text-yellow-700">Warnungen</h3>
                            <ul id="validationWarningsList" class="space-y-2"></ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
