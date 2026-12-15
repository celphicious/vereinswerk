@extends('layouts.app')

@section('heading', 'Mitglieder')
@section('subheading', 'Stammdaten und Kontakte verwalten')

@section('actions')
    <a href="{{ url('createMember') }}" class="vw-btn vw-btn-primary !py-2 !text-sm">
        <i data-lucide="plus" class="h-4 w-4"></i>
        Neues Mitglied
    </a>
@endsection

@include('partials.datatables-assets')

@push('headscript')
<script type="text/javascript">
	// Mitgliedsarten (Code => Name/Farbe) für die Badges in den Listen
	window.vwTypes = @json($types->mapWithKeys(fn ($t) => [$t->code => ['name' => $t->name, 'color' => $t->badgeColor(), 'description' => (string) $t->description]]));

	function vwTypeBadge(code) {
		var t = window.vwTypes[code];
		var esc = function (v) { return $('<div>').text(v == null ? '' : v).html(); };
		if (!t) {
			return esc(code);
		}
		return '<span title="' + esc(t.description) + '" style="display:inline-block;white-space:nowrap;border-radius:999px;padding:2px 10px;font-size:12px;font-weight:600;background:' + t.color + '1f;color:' + t.color + ';box-shadow:inset 0 0 0 1px ' + t.color + '55;">' + esc(t.name) + '</span>';
	}
	
				function format ( d ) {
					
					var mainC = "";
					var billC = "";
					var regC = "";
					var mailC = [];
					jQuery.each( d.persons, function( i, val ) {
					   var titel = "";
					   if(val.titel){
						   titel = val.titel;
					   }
						if(val.type == 'f'){
							mainC = "<li><strong><a href='showPerson/"+val.id+"'>Hauptkontakt: "+val.anrede +" "+titel+" "+val.vorname+" "+val.nachname+"</a></strong></li>";
						}
						if(val.type == 'b'){
							billC = "<li><a href='showPerson/"+val.id+"'>Rechnungsempfänger: "+val.anrede +" "+titel+" "+val.vorname+" "+val.nachname+"</a></li>";
						}
						if(val.type == 'c'){
							regC = "<li><a href='showPerson/"+val.id+"'>Regulierer: "+val.anrede +" "+titel+" "+val.vorname+" "+val.nachname;+"</a></li>";
						}
						if(val.type == 'a'){
							var tempStr = "<li><a href='showPerson/"+val.id+"'>Mailempfänger: "+val.anrede +" "+titel+" "+val.vorname+" "+val.nachname+"</a></li>";
							mailC.push(tempStr);
						}
					});
					   
					return "<ul>"+mainC+billC+regC+mailC.join("\n")+"</ul>";
				}
			  
			  $(function () {
	
			    var table = $("#tablenorm").DataTable({
					"language": {
					            "url": "css/German.json"
					        },
			        processing: true,
			        serverSide: true,
					lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Alle"]],
					dom:            "lBfrtip",
					buttons:        [ {extend: 'colvis',text:"Attributwahl"}, { extend: 'print', text: "<i class='fas fa-print'></i>"}, {extend:'pdf', text:"<i class='far fa-file-pdf'></i>"},{ extend: 'excel', text: "<i class='far fa-file-excel'></i>", exportOptions: { modifier: { order : 'index', page: 'all', search: 'none' } } },],
			        ajax: "{{ url('mem-normal') }}",
			        columns: [
						{
			                "class":          "details-control",
			                "orderable":      false,
			                "data":           null,
			                "defaultContent": ""
			            },
			            {data: 'mitgliedsstatus', name: 'mitgliedsstatus'},
			            {data: 'kurzname', name: 'kurzname'},
			            {data: 'status', name: 'status'},
			            {data: 'firmaRender', name: 'firmaRender', orderable: true, searchable: true},
			            {data: 'strasse', name: 'strasse'},
			            {data: 'webseite', name: 'webseite'},
						{data: 'ustidnr', name: 'ustidnr'},
			            {
			                data: 'action', 
			                name: 'action', 
			                orderable: true, 
			                searchable: true
			            },
			        ],
					"columnDefs": [
				            	{
					               "render": function (data, type, row) {
					                        return type === 'display' ? vwTypeBadge(data) : data;
					                    },
					                    "targets": 1,
					                },
				            	{
					               "render": function (data, type, row) {
									   var status = "";
									   switch (row["status"]) {
									      case "a":
									       status = "gekündigt";
									       break;
									      case "b":
									       status = "ausgeschieden";
									       break;
									      case "c":
									       status = "insolvent";
									       break;
									      case "d":
									       status = "aktiv";
									       break;    
									      case "e":
									       status = "passiv";
									       break;    
									   }
					                        return status;
					                    },
					                    "targets": 3,
					                },
								/*{
					               "render": function (data, type, row) {
									   return data;
					                    },
					                    "targets": 4,
					                },*/
								{
					               "render": function (data, type, row) {
									   var strasse = (row["strasse"] == null) ? '' : row["strasse"];
									   var ort = (row["ort"] == null) ? '' : row["ort"];
									   var plz = (row["plz"] == null) ? '' : row["plz"];
									   
					                   var result = strasse + '\n' + plz + ' ' + ort;
					                        return result;
					                    },
					                    "targets": 5,
					                },
								{	
 					               "render": function (data, type, row) {
									   var hrnr = ((row["hrnummer"] == null) ? '--' : row["hrnummer"]);
									   var ustnr = ((row["ustidnr"] == null) ? '--' : row["ustidnr"]);
 					                   var result = hrnr + " / " +ustnr;
 					                        return result;
 					                    },
 					                    "targets": 7,
 					                },            

					         ],
							 createdRow: function ( row, data, index ) {
					             if (data.isPerson && !data.persons.some(function (p) { return p.type != 'e' && p.type != 'f'; })) {
					               var td = $(row).find("td:first");
					               td.removeClass( 'details-control' );
					             }
				           	}
			    });
									
			  
			    var tablenew = $("#tablenew").DataTable({
					"language": {
					            "url": "css/German.json"
					        },
			        processing: true,
			        serverSide: true,
			        ajax: "{{ url('mem-new') }}",
			        columns: [
						{
			                "class":          "details-control3",
			                "orderable":      false,
			                "data":           null,
			                "defaultContent": ""
			            },
			            {data: 'mitgliedsstatus', name: 'mitgliedsstatus'},
			            {data: 'kurzname', name: 'kurzname'},
			            {data: 'status', name: 'status'},
			            {data: 'firmaRender', name: 'firmaRender'},
			            {data: 'strasse', name: 'strasse'},
			            {data: 'webseite', name: 'webseite'},
						{data: 'ustidnr', name: 'ustidnr'},
			            {
			                data: 'action', 
			                name: 'action', 
			                orderable: true, 
			                searchable: true
			            },
			        ],
					"columnDefs": [
				            	{
					               "render": function (data, type, row) {
					                        return type === 'display' ? vwTypeBadge(data) : data;
					                    },
					                    "targets": 1,
					                },
				            	{
					               "render": function (data, type, row) {
									   var status = "";
									   switch (row["status"]) {
									      case "a":
									       status = "gekündigt";
									       break;
									      case "b":
									       status = "ausgeschieden";
									       break;
									      case "c":
									       status = "insolvent";
									       break;
									      case "d":
									       status = "aktiv";
									       break;    
									      case "e":
									       status = "passiv";
									       break;    
									   }
					                        return status;
					                    },
					                    "targets": 3,
					                },
								{
					               "render": function (data, type, row) {
									   return data;
					                    },
					                    "targets": 4,
					                },
								{
					               "render": function (data, type, row) {
									   var strasse = (row["strasse"] == null) ? '' : row["strasse"];
									   var ort = (row["ort"] == null) ? '' : row["ort"];
									   var plz = (row["plz"] == null) ? '' : row["plz"];
									   
					                   var result = strasse + '\n' + plz + ' ' + ort;
					                        return result;
					                    },
					                    "targets": 5,
					                },
								{	
 					               "render": function (data, type, row) {
									   var hrnr = ((row["hrnummer"] == null) ? '--' : row["hrnummer"]);
									   var ustnr = ((row["ustidnr"] == null) ? '--' : row["ustidnr"]);
 					                   var result = hrnr + " / " +ustnr;
 					                        return result;
 					                    },
 					                    "targets": 7,
 					                },            

					         ],
							 createdRow: function ( row, data, index ) {
					             if (data.isPerson && !data.persons.some(function (p) { return p.type != 'e' && p.type != 'f'; })) {
					               var td = $(row).find("td:first");
								 console.log("this is a PM new ");
								 console.log("td");
								 
					               td.removeClass( 'details-control3' );
					             }
				           	}
			    });
				
				
				// Filter nach Mitgliedsart
				$('#typeFilter').on('change', function () {
					table.column(1).search(this.value ? '^' + this.value + '$' : '', true, false).draw();
				});

				// Add event listener for opening and closing details -norm
				$('.yajra-datatable tbody').on('click', 'td.details-control', function () {
				    var tr = $(this).parents('tr');
					console.log("child show/hide for norm");
				    var row = table.row( tr );

				    if ( row.child.isShown() ) {
				        // This row is already open - close it
				        row.child.hide();
				        tr.removeClass('shown');
				    }
				    else {
						/*if(row.find("td:first").text()=="PM"){
							console.log("this is a PM!");
						}*/
				        // Open this row (the format() function would return the data to be shown)
				        row.child( format(row.data()) ).show();
				        tr.addClass('shown');
				    }
				} );
				
				// Add event listener for opening and closing details -deb
				$('.yajra-datatable tbody').on('click', 'td.details-control2', function () {
				    var tr = $(this).parents('tr');
					console.log("child show/hide for deb");
				    var row = tabledeb.row( tr );

				    if ( row.child.isShown() ) {
				        // This row is already open - close it
				        row.child.hide();
				        tr.removeClass('shown');
				    }
				    else {
						/*if(row.find("td:first").text()=="PM"){
							console.log("this is a PM!");
						}*/
				        // Open this row (the format() function would return the data to be shown)
				        row.child( format(row.data()) ).show();
				        tr.addClass('shown');
				    }
				} );
				
				// Add event listener for opening and closing details -new
				$('.yajra-datatable tbody').on('click', 'td.details-control3', function () {
				    var tr = $(this).parents('tr');
					console.log("child show/hide for new");
				    var row = tablenew.row( tr );

				    if ( row.child.isShown() ) {
				        // This row is already open - close it
				        row.child.hide();
				        tr.removeClass('shown');
				    }
				    else {
						/*if(row.find("td:first").text()=="PM"){
							console.log("this is a PM!");
						}*/
				        // Open this row (the format() function would return the data to be shown)
				        row.child( format(row.data()) ).show();
				        tr.addClass('shown');
				    }
				} );
    
			  });
			</script>
@endpush

@section('content')
<div class="space-y-6">
    <x-ui.list-panel
        title="Normale Mitglieder"
        tip="Aktive und bestätigte Mitglieder. Zeile aufklappen zeigt Kontaktpersonen."
    >
        <div class="mb-3 flex flex-wrap items-center gap-2 text-sm">
            <label for="typeFilter" class="vw-label !mb-0">Mitgliedsart</label>
            <select id="typeFilter" class="vw-input !w-auto">
                <option value="">Alle</option>
                @foreach($types as $type)
                    <option value="{{ $type->code }}">{{ $type->name }}{{ $type->active ? '' : ' (inaktiv)' }}</option>
                @endforeach
            </select>
        </div>
        <table name="tablenorm" id="tablenorm" class="table table-bordered yajra-datatable w-full">
            <thead>
                <tr>
                    <th></th>
                    <th>Typ</th>
                    <th>Kurzname</th>
                    <th>Status</th>
                    <th>Firma/Name</th>
                    <th>Adresse</th>
                    <th>Webseite</th>
                    <th>HR / UStID Nr</th>
                    <th>Aktionen</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </x-ui.list-panel>

    <x-ui.list-panel
        title="Neuanmeldungen"
        description="Noch nicht bestätigte Anmeldungen"
        tip="Nach Prüfung über Bearbeiten freischalten."
    >
        <table name="tablenew" id="tablenew" class="table table-bordered yajra-datatable w-full">
            <thead>
                <tr>
                    <th></th>
                    <th>Typ</th>
                    <th>Kurzname</th>
                    <th>Status</th>
                    <th>Firma/Name</th>
                    <th>Adresse</th>
                    <th>Webseite</th>
                    <th>HR / UStID Nr</th>
                    <th>Aktionen</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </x-ui.list-panel>

</div>
@endsection
