@extends('layouts.app')

@section('heading', 'Debitoren / Kreditoren')
@section('subheading', 'Geschäftspartner für Rechnungen und Buchungen')

@include('partials.datatables-assets')

@push('headscript')
<script type="text/javascript">
	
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
	
			   
									
			    var tabledeb = $("#tabledeb").DataTable({
					"language": {
					            "url": "css/German.json"
					        },
			        processing: true,
			        serverSide: true,
			        ajax: "{{ url('mem-deb') }}",
			        columns: [
						{
			                "class":          "details-control2",
			                "orderable":      false,
			                "data":           null,
			                "defaultContent": ""
			            },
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
					                    "targets": 2,
					                },
								{
					               "render": function (data, type, row) {
									   var strasse = (row["strasse"] == null) ? '' : row["strasse"];
									   var ort = (row["ort"] == null) ? '' : row["ort"];
									   var plz = (row["plz"] == null) ? '' : row["plz"];
									   
					                   var result = strasse + '\n' + plz + ' ' + ort;
					                        return result;
					                    },
					                    "targets": 4,
					                },
								{	
 					               "render": function (data, type, row) {
									   var hrnr = ((row["hrnummer"] == null) ? '--' : row["hrnummer"]);
									   var ustnr = ((row["ustidnr"] == null) ? '--' : row["ustidnr"]);
 					                   var result = hrnr + " / " +ustnr;
 					                        return result;
 					                    },
 					                    "targets": 6,
 					                },            

					         ]
			    });
				
			    var tablekred = $("#tablekred").DataTable({
					"language": {
					            "url": "css/German.json"
					        },
			        processing: true,
			        serverSide: true,
			        ajax: "{{ url('mem-kred') }}",
			        columns: [
			            {data: 'kurzname', name: 'kurzname'},
			            {data: 'status', name: 'status'},
			            {data: 'firmaRender', name: 'firmaRender'},
			            {data: 'strasse', name: 'strasse'},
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
					                    "targets": 1,
					                },
								{
					               "render": function (data, type, row) {
									   return data;
					                    },
					                    "targets": 2,
					                },
								{
					               "render": function (data, type, row) {
									   var strasse = (row["strasse"] == null) ? '' : row["strasse"];
									   var ort = (row["ort"] == null) ? '' : row["ort"];
									   var plz = (row["plz"] == null) ? '' : row["plz"];
									   
					                   var result = strasse + '\n' + plz + ' ' + ort;
					                        return result;
					                    },
					                    "targets": 3,
					                },
								{	
 					               "render": function (data, type, row) {
									   var hrnr = ((row["hrnummer"] == null) ? '--' : row["hrnummer"]);
									   var ustnr = ((row["ustidnr"] == null) ? '--' : row["ustidnr"]);
 					                   var result = hrnr + " / " +ustnr;
 					                        return result;
 					                    },
 					                    "targets": 4,
 					                },            

					         ]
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
				    var row = tablekred.row( tr );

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
        title="Debitoren"
        tip="Debitoren für Ausgangsrechnungen."
        :action-href="url('createMember/DB')"
        action-label="Neuer Debitor"
        action-tip="Neuen Debitor anlegen"
    >
        <table name="tabledeb" id="tabledeb" class="table table-bordered yajra-datatable w-full">
            <thead>
                <tr>
                    <th></th>
                    <th>Kurzname</th>
                    <th>Status</th>
                    <th>Firma</th>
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
        title="Kreditoren"
        tip="Kreditoren für Eingangsrechnungen."
        :action-href="url('createMember/KR')"
        action-label="Neuer Kreditor"
        action-tip="Neuen Kreditor anlegen"
    >
        <table name="tablenew" id="tablekred" class="table table-bordered yajra-datatable w-full">
            <thead>
                <tr>
                    <th>Kurzname</th>
                    <th>Status</th>
                    <th>Firma/Name</th>
                    <th>Adresse</th>
                    <th>HR / UStID Nr</th>
                    <th>Aktionen</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </x-ui.list-panel>

			
</div>
@endsection
