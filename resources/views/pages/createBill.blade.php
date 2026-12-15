@extends('layouts.app')

@section('heading', 'Rechnungswesen')
@section('subheading', 'Rechnungen erzeugen, prüfen und exportieren')

@include('partials.datatables-assets', ['rowGroup' => true])

@push('headstyle')
	<style>
		 .redClass {background-color: rgba(248,131,121,0.3);}
		 .mintClass {background-color: rgba(170,240,209,0.5);}
		 .tealClass {background-color: rgba(0,128,128,0.2);}

		 #billPdfOverlay {
			position: fixed;
			inset: 0;
			z-index: 80;
			display: none;
			align-items: center;
			justify-content: center;
			padding: 1rem;
		 }
		 #billPdfOverlay.is-open { display: flex; }
		 #billPdfOverlayBackdrop {
			position: absolute;
			inset: 0;
			background: rgba(15, 23, 42, 0.55);
		 }
		 #billPdfOverlayPanel {
			position: relative;
			display: flex;
			flex-direction: column;
			width: min(1100px, 96vw);
			height: min(90vh, 920px);
			background: #fff;
			border: 1px solid #d7dde5;
			border-radius: 1rem;
			box-shadow: 0 25px 50px -12px rgba(0,0,0,.35);
			overflow: hidden;
		 }
		 #billPdfOverlayHeader {
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 1rem;
			padding: 0.75rem 1rem;
			border-bottom: 1px solid #d7dde5;
			background: #f8fafc;
		 }
		 #billPdfOverlayTitle {
			margin: 0;
			font-size: 0.95rem;
			font-weight: 600;
			color: #0f172a;
			overflow: hidden;
			text-overflow: ellipsis;
			white-space: nowrap;
		 }
		 #billPdfOverlayFrame {
			flex: 1;
			width: 100%;
			border: 0;
			background: #e2e8f0;
		 }
		 #billPdfOverlayFooter {
			display: flex;
			justify-content: flex-end;
			gap: 0.5rem;
			padding: 0.75rem 1rem;
			border-top: 1px solid #d7dde5;
			background: #f8fafc;
		 }
		 a.bill-pdf-preview {
			cursor: pointer;
			text-decoration: underline;
			text-underline-offset: 2px;
		 }
	</style>
@endpush

@push('headscript')
	<script>
		
		var itemCount = 1;
		
	$(document).ready(function() {
		
		var collapsedGroups = {};
		$('#billTable tbody').on('click', 'tr.dtrg-start', function () {
				console.log("clicked group");
		        var name = $(this).data('name');
		        collapsedGroups[name] = !collapsedGroups[name];
		        table.draw(false);
		    });  
			
			
		// DATATABLES STUFF
			
	    var table = $("#billTable").DataTable({
			"language": {
			            "url": "css/GermanBill.json"
			        },
	        processing: true,
	        serverSide: true,
			lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Alle"]],
			dom:            "lBfrtip",
			buttons:        [ {extend: 'colvis',text:"Attributwahl"}, { extend: 'print', text: "<i class='fas fa-print'></i>"}, {extend:'pdf', text:"<i class='far fa-file-pdf'></i>"},{ extend: 'excel', text: "<i class='far fa-file-excel'></i>", exportOptions: { modifier: { order : 'index', page: 'all', search: 'none' } } },],
	        ajax: "{{ url('get-bills') }}",
			rowGroup: {
			        // Uses the 'row group' plugin
			        dataSrc: 'rechnungstyp',
				startRender: function (rows, group) {
				            var collapsed = !!collapsedGroups[group];

				            rows.nodes().each(function (r) {
				                r.style.display = collapsed ? 'none' : '';
				            });    

							var groupname = "";
				            // Add category name to the <tr>. NOTE: Hardcoded colspan
							if(group == "a" || group == "b"){
								groupname = "Beitragsrechnungen";
								
							}
							if(group == "c"){
								groupname = "Debitorrechnungen";
								
							}
							if(group == "d"){
								groupname = "Kreditorrechnungen";
								
							}
							if(group == "s"){
								groupname = "Stornorechnungen";
								
							}
				            return $('<tr/>')
				                .append('<td colspan="6">' + groupname + ' (' + rows.count() + ')</td>')
				                .attr('data-name', group)
				                .toggleClass('collapsed', collapsed);
				        }
			      },
	        columns: [
	            {data: 'rechnungstyp', name: 'rechnungstyp'},
	            {data: 'filePath', name: 'filePath'},
	            {data: 'rechnungsdatumintern', name: 'rechnungsdatumintern'},
	            {data: 'rechnungsdatum', name: 'rechnungsdatum'},
	            {data: '', name: 'schuldner'},
				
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
					   var billType = "";
					   switch (row["rechnungstyp"]) {
					      case "a":
					       billType = "<span title='Beitragsrechnung'>MB</span>";
					       break;
					      case "b":
					       billType = "<span title='Beitragsrechnung unterjährig'>MB-U</span>";
					       break;
					      case "c":
					       billType = "<span title='Debitor-Rechnung'>DB</span>";
					       break;
					      case "d":
					       billType = "<span title='Kreditor-Rechnung'>KR</span>";
					       break;
					      case "s":
					       billType = "<span title='Stornorechnung'>ST</span>";
					       break;
					   }
	                        return billType;
	                    },
	                    "targets": 0,
	                },
				{
	               "render": function (data, type, row) {
					   var companyName = "";
					   companyName = row["pay_member"].display_name || row["pay_member"].kurzname || "";
	                        return companyName;
	                    },
	                    "targets": 4,
	                },
					{
		               "render": function (data, type, row) {
						   var link = "";
						   if(row['rechnungstyp']=='d'){
							   link = row['rechnungszeichen'];
						   }else{
							   var file = row['filePath'] || '';
							   var safeFile = $('<div>').text(file).html();
							   link = "<a href=\"#\" class=\"bill-pdf-preview\" data-pdf=\"/loadBill/"+encodeURIComponent(file)+"\" data-title=\""+safeFile+"\">"+safeFile+"</a>";
						   }
		                        return link;
		                    },
		                    "targets": 1,
		                },
					{
		               "render": function (data, type, row) {
						   var formDate = new Date(row['rechnungsdatumintern']);
						   var stringResult = ('0' + formDate.getDate()).slice(-2) + '.'
+ ('0' + (formDate.getMonth()+1)).slice(-2) + '.'
+ formDate.getFullYear();
		                        return stringResult;
		                    },
		                    "targets": 2,
		                },
						
					{
		               "render": function (data, type, row) {
						   var formDate = new Date(row['rechnungsdatum']);
						   var stringResult = ('0' + formDate.getDate()).slice(-2) + '.'
+ ('0' + (formDate.getMonth()+1)).slice(-2) + '.'
+ formDate.getFullYear();
		                        return stringResult;
		                    },
		                    "targets": 3,
		                },
						          

			         ],
					 createdRow: function ( row, data, index ) {
			             if (data.rechnungstyp == 'd') {
			               //var td = $(row).find("td:first");
			               //td.removeClass( 'details-control' );
	                       $(row).addClass('redClass');
			             }
			             if (data.rechnungstyp == ('a' || 'b') ) {
			               //var td = $(row).find("td:first");
			               //td.removeClass( 'details-control' );
	                       $(row).addClass('tealClass');
			             }
			             if (data.rechnungstyp == 'c') {
			               //var td = $(row).find("td:first");
			               //td.removeClass( 'details-control' );
	                       $(row).addClass('mintClass');
			             }
		           	}
	    });
			
		// DATATABLES END

		$('#hiddenNewKreditor').hide(0);
		
		$('#toggleButton').bootstrapToggle('off');
		$('#togglekreditor').bootstrapToggle('off');
		$('#toggleButtonSticker').bootstrapToggle('off');
		$('#toggleStickerOnly').bootstrapToggle('off');
		
		let tabID = localStorage.getItem('activeBillTab');
		if($(tabID) != null){
  			$(tabID).tab('show');
     	   	$('a[href="'+tabID+'"]').addClass('active');		
		}else{
  			$("#tab1").tab('show');
     	   	$('a[href="#tab1"]').addClass('active');	
		}
		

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

		$('#datepicker').datepicker('setDate', new Date());
		$('#datepickerbeleg').datepicker('setDate', new Date());
		$('#datepickerfaellig').datepicker('setDate', new Date());
		
		$('#toggleButton').change(function() {
			console.log("changed selection! "+$(this).prop('checked'));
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
		
		$('#togglekreditor').change(function() {
			if($(this).prop('checked')){
		        $('#singlekreditor').prop('disabled', true);
		        $('.selectpicker').selectpicker('refresh');
		        $('#newkreditor').val("new");
				$('#hiddenNewKreditor').show('slow');
				
			}else{
		        $('#singlekreditor').prop('disabled', false);
		        $('.selectpicker').selectpicker('refresh');
		        $('#newkreditor').val("known");
				$('#hiddenNewKreditor').hide(0);
				
			}
	    });
		
		$('a[data-toggle="tab"]').on('shown.bs.tab', function(event) {
		  let activeTab = $(event.target), // activated tab
		      id = activeTab.attr('href'); // active tab href

		     // set id in html5 localstorage for later usage      
		     localStorage.setItem('activeBillTab', id);

		});
		
		
		$('#toggleRechnungSticker').change(function() {
			console.log("changed selection! "+$(this).prop('checked'));
			if($(this).prop('checked')){
		        $('#rechnungSticker').val("rechnung");
			}else{
		        $('#rechnungSticker').val("normal");
			}
	    })
		
		$('#toggleStickerOnly').change(function() {
			console.log("changed selection! "+$(this).prop('checked'));
			if($(this).prop('checked')){
		        $('#StickerOnly').val("logo");
			}else{
		        $('#StickerOnly').val("normal");
			}
	    })
		
		$('#toggleReguliererSticker').change(function() {
			console.log("changed selection! "+$(this).prop('checked'));
			if($(this).prop('checked')){
		        $('#reguliererSticker').val("regulierer");
			}else{
		        $('#reguliererSticker').val("normal");
			}
	    })
		
		$('#toggleButtonSticker').change(function() {
			console.log("changed selection! "+$(this).prop('checked'));
			if($(this).prop('checked')){
		        $('#singlesticker').prop('disabled', false);
		        $('.selectpicker').selectpicker('refresh');
		        $('#selOrAllSticker').val("sel");
			}else{
		        $('#singlesticker').prop('disabled', true);
		        $('.selectpicker').selectpicker('refresh');
		        $('#selOrAllSticker').val("all");
			}
	    })
		
		$('#pBarDiv').hide();
		
		$("#downloadBills").click(function(e){
			 window.open("/loadBillArchive/"+$('#billperiodDownload').val()+"/"+$('#billtypeDownload').val()); 
		});
		
		$("#addBillItem").click(function(e){
			console.log(itemCount);
			$('#itemTableBody').append("<tr><td><input id='billItemName' name='billItemName["+itemCount+"]' type='text' value='Postenbezeichner'></td><td> <input id='billItemAmount' onchange='changeSums();'  class='changesSum' name='billItemAmount["+itemCount+"]' type='text' value='1'></td><td> <input type='text' id='billItemPrice' onchange='changeSums();'  class='changesSum' name='billItemPrice["+itemCount+"]' value='0.00'></td><td> <input type='text' id='billItemSum' name='billItemSum["+itemCount+"]' value='0'></td><td><a class='vw-btn vw-btn-ghost !py-1 !px-2 removeBillItem' id='removeBillItem["+itemCount+"]' style='cursor:pointer'><i class='fas fa-minus-circle'></i></a></td></tr>");
			itemCount++;
			var sum = 0;
			for(i = 0; i < itemCount; i++){
				sum += $('#billItemSum['+i+']').val();
			}
			$('#itemWholeSum').html(sum);
		});
		
		$("#itemTableBody").on('click', '.removeBillItem', function() {
			console.log("removing billitem");
			console.log("this index: "+$("tr").index($(this).closest("tr")));
			var startIdx = $("tr").index($(this).closest("tr"));
			for(i = startIdx; i < itemCount; i++){
				$("[name='billItemName["+i+"]']").attr('name',"billItemName["+(i-1)+"]");
				$("[name='billItemAmount["+i+"]']").attr('name',"billItemAmount["+(i-1)+"]");
				$("[name='billItemPrice["+i+"]']").attr('name',"billItemPrice["+(i-1)+"]");
				$("[name='billItemSum["+i+"]']").attr('name',"billItemSum["+(i-1)+"]");
			}
			itemCount--;
			$(this).closest('tr').remove();
		});		
		
		changeSums();

		function openBillPdfOverlay(url, title) {
			$('#billPdfOverlayTitle').text(title || 'Rechnung');
			$('#billPdfOverlayFrame').attr('src', url);
			$('#billPdfOverlayOpenTab').attr('href', url);
			$('#billPdfOverlay').addClass('is-open').attr('aria-hidden', 'false');
			$('body').css('overflow', 'hidden');
		}

		function closeBillPdfOverlay() {
			$('#billPdfOverlay').removeClass('is-open').attr('aria-hidden', 'true');
			$('#billPdfOverlayFrame').attr('src', 'about:blank');
			$('#billPdfOverlayOpenTab').attr('href', '#');
			$('body').css('overflow', '');
		}

		$('#billTable').on('click', 'a.bill-pdf-preview', function(e) {
			e.preventDefault();
			var url = $(this).data('pdf');
			var title = $(this).data('title') || $(this).text();
			if (url) {
				openBillPdfOverlay(url, title);
			}
		});

		$('#billPdfOverlayClose, #billPdfOverlayCloseBottom, #billPdfOverlayBackdrop').on('click', function() {
			closeBillPdfOverlay();
		});

		$(document).on('keydown', function(e) {
			if (e.key === 'Escape' && $('#billPdfOverlay').hasClass('is-open')) {
				closeBillPdfOverlay();
			}
		});
		
		function unlockBillUi(msg) {
			$('#createBillButton').removeClass('opacity-50 pointer-events-none').removeAttr('aria-disabled');
			$('#resetBillProgressBtn').show();
			if (msg) {
				$('#workStatusText').html(msg);
			}
		}

		function lockBillUi() {
			$('#createBillButton').addClass('opacity-50 pointer-events-none').attr('aria-disabled', 'true');
			$('#resetBillProgressBtn').show();
		}

		$("#resetBillProgressBtn").click(function(e) {
			e.preventDefault();
			if (!confirm('Hängengebliebene Rechnungserstellung freigeben?')) {
				return;
			}
			$.ajax({
				type: 'POST',
				url: '{{ url('/billGenerationReset') }}',
				headers: {
					'X-Requested-With': 'XMLHttpRequest',
					'X-CSRF-TOKEN': "{{ csrf_token() }}"
				},
				success: function() {
					billProgressDone = false;
					$('#pBarDiv').hide();
					$('#finishCheck').hide();
					$('#workStatus').show();
					$('#workStatusText').html('initialisiere Rechnungserstellung ...');
					$('#pBar').attr('aria-valuenow', 0).css('width', '0%');
					unlockBillUi();
					$('#resetBillProgressBtn').hide();
				},
				error: function(xhr) {
					alert('Sperre konnte nicht aufgehoben werden: ' + (xhr.responseJSON && xhr.responseJSON.error ? xhr.responseJSON.error : xhr.status));
				}
			});
		});

		$("#createBillButton").click(function(e) {
		    e.preventDefault();
			if ($(this).hasClass('pointer-events-none')) {
				return;
			}
			console.log("sending ajax ...");
			billProgressDone = false;
			billJobStartedHere = true;
			$('#pBarDiv').show();
			$('#workStatus').show();
			$('#finishCheck').hide();
			$('#workStatusText').html("initialisiere Rechnungserstellung ...");
			lockBillUi();

		    $.ajax({
		        type: "POST",
		        url: "/calcBill",
		        data: { 
		            billperiod: $('#billperiod').val(),
					selmembers: $('#singlebill').val(),
					selOrAll: $('#selOrAll').val(),
					_token: "{{ csrf_token() }}"
		        },
				headers: {
					'X-Requested-With': 'XMLHttpRequest',
					'X-CSRF-TOKEN': "{{ csrf_token() }}"
				},
			    success: function(response){
			        console.log(response);
					if (!billProgressTimer) {
						billProgressTimer = setInterval(pollBillProgress, 2000);
					}
					pollBillProgress();
			    },
		        error: function(xhr) {
					billJobStartedHere = false;
					var msg = (xhr.responseJSON && xhr.responseJSON.error)
						? xhr.responseJSON.error
						: ('HTTP ' + xhr.status + ' – Rechnungserstellung konnte nicht gestartet werden.');
					if (xhr.responseJSON && xhr.responseJSON.message && !xhr.responseJSON.error) {
						msg = xhr.responseJSON.message;
					}
		            console.error('calcBill error', xhr.status, xhr.responseJSON || xhr.responseText);
					unlockBillUi(msg);
					alert(msg);
		        }
		    });
		});
		
		
		$("#finishCheck").hide();
		$('#resetBillProgressBtn').hide();
		
		updateSollkonto();

	    updateSelectOrder($('#singlebill'));
	    updateSelectOrder($('#singlesticker'));
  
     $('#singlesticker').on('change', function() {
   	 	 updateSelectOrder($(this));
         });
  
	     $('#singlebill').on('change', function() {
	   	 	 updateSelectOrder($(this));
	         });
			 
		$('#singledbill').on('change',function(){
			updateSollkonto();
		});
		
		$('#singlekreditor').on('change',function(){
			updateSollkonto();
		});
		
		var billProgressTimer = null;
		var billProgressDone = false;
		// Nur true, wenn calcBill in DIESEM Seitenaufruf gestartet wurde –
		// verhindert Reload-Loop bei altem status=completed im Cache.
		var billJobStartedHere = false;

		function clearBillProgressServer() {
			$.ajax({
				type: 'POST',
				url: '{{ url('/billGenerationReset') }}',
				headers: {
					'X-Requested-With': 'XMLHttpRequest',
					'X-CSRF-TOKEN': "{{ csrf_token() }}"
				}
			});
		}

		function stopBillPolling() {
			if (billProgressTimer) {
				clearInterval(billProgressTimer);
				billProgressTimer = null;
			}
		}

		function pollBillProgress() {
			$.getJSON('{{ url('/billGenerationStatus') }}', function(e) {
				if (e.status === 'idle') {
					return;
				}

				// Veralteter Abschluss vom letzten Lauf: still zurücksetzen, kein Reload
				if (e.status === 'completed' && !billJobStartedHere) {
					stopBillPolling();
					clearBillProgressServer();
					return;
				}

				if (e.status === 'queued') {
					$('#pBarDiv').show();
					lockBillUi();
					$('#workStatusText').html('Rechnungserstellung in der Warteschlange …');
					return;
				}
				if (e.status === 'failed') {
					$('#pBarDiv').show();
					unlockBillUi('Fehler: ' + (e.error || 'Rechnungserstellung fehlgeschlagen') + ' – bitte Sperre aufheben und erneut versuchen.');
					stopBillPolling();
					return;
				}
				if (!e.total || e.total <= 0) {
					if (e.status === 'running') {
						$('#pBarDiv').show();
						lockBillUi();
						$('#workStatusText').html('Rechnungserstellung läuft …');
					}
					return;
				}

				var pct = Math.min(100, (e.current / e.total) * 100);
				if (e.status === 'running') {
					$('#pBarDiv').show();
					lockBillUi();
				} else if (e.status === 'completed') {
					$('#createBillButton').removeClass('opacity-50 pointer-events-none').removeAttr('aria-disabled');
					$('#resetBillProgressBtn').hide();
				}
				$("#workStatus").show(200);
				$('#pBar').removeClass("bg-warning");
				$('#pBar').attr('aria-valuenow', pct).css('width', pct + '%');
				$('#workStatusText').html(e.current + "/" + e.total + " Rechnungen erstellt");
				$('#workStatusTextTop').html("Rechnungserstellung läuft im Hintergrund: " + e.current + "/" + e.total);

				if (e.status === 'completed' && billJobStartedHere && !billProgressDone) {
					billProgressDone = true;
					stopBillPolling();
					clearBillProgressServer();
					setTimeout(function(){
						$("#workStatus").hide(200);
						$("#finishCheck").show(150);
						$('#finishCheckText').html("Fertig!");
						setTimeout(function(){
							$('#pBarDiv').slideToggle("slow");
							$('#finishCheckText').html("");
							$("#finishCheck").hide();
							$('#pBar').attr('aria-valuenow', 0).css('width','0%');
							$("#workStatus").show();
							$('#workStatusText').html("initialisiere Rechnungserstellung ...");
							// kein location.reload – sonst Loop bei status=completed
						}, 1000);
					}, 1000);
				}
			});
		}

		pollBillProgress();
		billProgressTimer = setInterval(pollBillProgress, 2000);
	});
	
	function updateSollkonto(){
		var tmpString = $('#singledbill').find("option:selected").text();
		var firstChar = tmpString.charAt(0);
		var pickAcc;
		
		$("#sollkontodeb option").each(function()
		{
		    // Add $(this).val() to your list
			var ret = $(this).text().split(" ");
			if (ret[2].indexOf(firstChar) > -1)
			{
				pickAcc = $(this).val();
			}
		});
		
		$('#sollkontodeb').selectpicker('val',pickAcc);
		
		tmpString = $('#singlekreditor').find("option:selected").text();
		firstChar = tmpString.charAt(0);

		$("#habenkontokred option").each(function()
		{
		    // Add $(this).val() to your list
			var ret = $(this).text().split(" ");
			if (ret[2].indexOf(firstChar) > -1)
			{
				pickAcc = $(this).val();
			}
		});
		
		$('#habenkontokred').selectpicker('val',pickAcc);
		
		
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
	
	function updateSelectOrder($ref){
	var //note = $(this).find('option').first(),// the '--Select--' option
	    selected = $ref.find('option:selected'),
	    rest = $ref.find('option:not(:selected)');

	var sorter = (a, b) => {
	    let aName = a.innerText.toLowerCase(),
	        bName = b.innerText.toLowerCase();
	    return ((aName < bName) ? -1 : ((aName > bName) ? 1 : 0));
	};

	$ref
	    // adding '--Select--' 
	    // appending selected options sorted in alphabetical order
	    .append(selected.sort(sorter))
	    // adding the rest of the options sorted too
	    .append(rest.sort(sorter));
  
	      $ref.selectpicker('refresh');
	}
	</script>
@endpush

@section('content')
<div class="vw-form space-y-4">
    <x-form.section
        title="Abrechnungs-Funktionen"
        tip="Rechnungen erzeugen, Archiv herunterladen und Einstellungen pflegen."
        :collapsible="false"
    >
                <div class="tabbable">
                    <ul class="nav nav-tabs vw-tabs">
                        <li class="nav-item"><a class="nav-link" href="#tab1" data-toggle="tab">Beitragsrechnung</a></li>
                        <li class="nav-item"><a class="nav-link" href="#tab4" data-toggle="tab">Debitor</a></li>
						<li class="nav-item"><a class="nav-link" href="#tab5" data-toggle="tab">Kreditor</a></li>
                        <li class="nav-item"><a class="nav-link" href="#tab2" data-toggle="tab">Archiv</a></li>
						<li class="nav-item"><a class="nav-link" href="#tab6" data-toggle="tab">Aufkleber</a></li>
                        <li class="nav-item"><a class="nav-link" href="#tab3" data-toggle="tab">Einstellungen</a></li>
                    </ul>
                    <div class="tab-content mt-5">
                        <div class="tab-pane" id="tab1">
                            <form class="form-horizontal vw-form">
                                    <div class="form-group">
                                        <label class="control-label" for="toggleButton">Rechnung erstellen für</label>
                                        <div class="mt-2 flex flex-wrap items-center gap-3">
                                        <input type="checkbox" data-toggle="toggle" name="toggleButton" id="toggleButton" data-on="Einzelunternehmen" data-off="Alle&nbsp;Mitglieder&nbsp;(aktiv)" data-width="200px">
                                        <input type="hidden" name="selOrAll" id="selOrAll" value="all">
                                        <select id="singlebill" name="singlebill[]" multiple disabled class="selectpicker" data-live-search="true" required multiple>
                                            @foreach($members as $member)
                                                <option value="{{$member->id}}">{{$member->display_name}}@if($member->isPerson()) ({{ $member->type_name }})@endif</option>
                                            @endforeach
                                        </select>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="control-label" for="billperiod">Abrechnungsjahr</label>
                                        <select id="billperiod" name="billperiod" class="selectpicker" data-live-search="true" required>
                                            <option value="{{ (now()->year)+1 }}">{{ (now()->year)+1 }}</option>
                                            <option value="{{ (now()->year) }}">{{ (now()->year) }}</option>
                                            <option value="{{ (now()->year)-1 }}">{{ (now()->year)-1 }}</option>
											<option value="{{ (now()->year)-2 }}">{{ (now()->year)-2 }}</option>
											<option value="{{ (now()->year)-3 }}">{{ (now()->year)-3 }}</option>
											<option value="{{ (now()->year)-4 }}">{{ (now()->year)-4 }}</option>
                                        </select>
                                    </div>

					                <div class="my-6 rounded-xl border border-vw-line bg-slate-50/70 p-5" id="pBarDiv">
										<div class="progress" style="height: 12px; border-radius: 999px; overflow: hidden;">
											<div id="pBar" class="bg-warning progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
										</div>
										<div id="finishCheck" class="mt-4 text-center" style="display:none;"><i class="far fa-check-circle fa-3x text-vw-deep"></i><div id="finishCheckText" class="mt-2 text-sm text-slate-600"></div></div>
										<div id="workStatus" class="mt-4 text-center" style="visibility: visible;"><i class="fas fa-cog fa-spin fa-3x text-vw-deep"></i><div id="workStatusText" class="mt-2 text-sm text-slate-600">initialisiere Rechnungserstellung ...</div></div>
									</div>

                                    <a id="createBillButton" name="createBillButton" class="vw-btn vw-btn-primary" style="cursor:pointer">Rechnung(en) erstellen</a>
                                    <a id="resetBillProgressBtn" href="#" class="vw-btn vw-btn-ghost ml-2" style="display:none;cursor:pointer">Sperre aufheben</a>
                            </form>
                        </div>
                        <div class="tab-pane" id="tab4">
                            <form class="form-horizontal vw-form" method="POST" action="{{ action([\App\Http\Controllers\BillingController::class, 'createDBill']) }}" enctype="multipart/form-data">
                                <fieldset>
                                    @csrf

                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="singledbill">Rechnung erstellen für</label>
                                        <select id="singledbill" name="singledbill" class="selectpicker" data-live-search="true">
                                            @foreach($members as $member)
                                                @if($member->isDebitor())
                                                    <option value="{{$member->id}}">{{$member->display_name}}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
									
                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="datepicker">Rechnungsdatum wählen</label>
										<input class="my_date" id="datepicker" name="datepicker" width="276" />

                                    </div>

<br><br>
									<a class="vw-btn vw-btn-primary !py-2 !text-sm" id="addBillItem" style="cursor:pointer"><i class="fas fa-plus-circle"></i>&nbsp;Posten hinzufügen</a><br><br>
									<table>
										<tbody id="itemTableBody">
											<tr>
												<th>Rechnungsposten</th>
												<th>Menge</th>
												<th>Einzelpreis (&euro;)</th>
												<th>Teilsumme (&euro;)</th>
												<th></th>
											</tr>
											<tr>
												<td><input id='billItemName[0]' name='billItemName[0]' type='text' value="Postenbezeichner"></td>
												<td> <input id='billItemAmount' onchange='changeSums();' class='changesSum' name='billItemAmount[0]' type='text' value="1"></td>
												<td> <input type='text' id='billItemPrice' onchange='changeSums();'  class='changesSum' name='billItemPrice[0]' value="0.00"></td>
												<td> <input type='text' id='billItemSum' name='billItemSum[0]'></td>
												<td>
													<a class="vw-btn vw-btn-ghost !py-1 !px-2 removeBillItem" id="removeBillItem[0]" style="cursor:pointer"><i class="fas fa-minus-circle"></i></a>
												</td>
											</tr>
										</tbody>
									</table>
									<hr>
									<p>&nbsp;&nbsp;&nbsp;&nbsp;Gesamtsumme: <span id="itemWholeSum"></span>&euro;</p>
										
				                  <br><hr>
								 <h4 class="col-sm-4">Buchungsdaten:</h4>
 								<div class="form-group">
                                       <label class="col-sm-2 control-label" for="sollkontodeb">Auswahl Sollkonto</label>
 		                            <select id="sollkontodeb" name="sollkontodeb" class="selectpicker" data-live-search="true">
 									   @foreach($accounts->where('accountType','=','1') as $account)
                                         <option value="{{ $account->id }}">{{ $account->accountNumber }} {{  $account->accountName}}</option>
                                        @endforeach
 		                            </select>
                                   </div>

								<div class="form-group">
                                      <label class="col-sm-2 control-label" for="habenkontodeb">Auswahl Habenkonto (Erlöse)</label>
		                            <select id="habenkontodeb" name="habenkontodeb" class="selectpicker" data-live-search="true">
									   @foreach($accounts->where('accountType','=','4') as $account)
                                        <option value="{{ $account->id }}">{{ $account->accountNumber }} {{  $account->accountName}}</option>
                                       @endforeach
		                            </select>
                                  </div>
								
								<div class="form-group">
                                      <label class="col-sm-2 control-label" for="kostenstelledeb">Auswahl Kostenstelle</label>
		                            <select id="kostenstelledeb" name="kostenstelledeb" class="selectpicker" data-live-search="true">
									   @foreach($accounts->where('accountType','=','5') as $account)
                                        <option value="{{ $account->id }}">{{  $account->accountName}}</option>
                                       @endforeach
		                            </select>
                                  </div>
								
                                    <button style="cursor:pointer" type="submit" class="vw-btn vw-btn-primary">Rechnung erstellen</button>
                                </fieldset>
                            </form>
                        </div>
                        <div class="tab-pane" id="tab5">
                            <form class="form-horizontal vw-form" method="POST" action="{{ url('/createKBill') }}" enctype="multipart/form-data">
                                <fieldset>
                                    @csrf

                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="singlekreditor">Rechnung erfassen für</label>
                                        
                                        <input type="checkbox" data-toggle="toggle" name="togglekreditor" id="togglekreditor" data-on="neuen&nbsp;Kreditor" data-off="vorhandenen&nbsp;Kreditor" data-width="200px">
                                        <input type="hidden" name="newkreditor" id="newkreditor" value="known">
										<select id="singlekreditor" name="singlekreditor" class="selectpicker" data-live-search="true">
                                            @foreach($members as $member)
                                                @if($member->isKreditor())
                                                    <option value="{{$member->id}}">{{$member->display_name}}</option>
                                                @endif
                                            @endforeach
                                        </select>
										
										<div id="hiddenNewKreditor">
											<div class="mt-4 mb-2 rounded-xl border border-vw-line bg-sky-50 p-4">
								         		@include('pages.membercreatehelper.kreditorupper')
											</div>
										</div>
										
									</div>
									<hr>
									<h4 class="col-md-4">Rechnungsdaten:</h4><br>
                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="datepicker">Belegdatum wählen</label>
										<input class="my_date" id="datepickerbeleg" name="datepickerbeleg" width="276" />

                                    </div>
									
                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="datepicker">Fälligkeitsdatum wählen</label>
										<input class="my_date" id="datepickerfaellig" name="datepickerfaellig" width="276" />

                                    </div>
									
									<div class="form-group">
                                        <label class="col-sm-2 control-label" for="kassenzeichenkredit">Rechnungsnummer oder Kassenzeichen</label>				<div class="col-lg-6">						
									<input id="kassenzeichenkredit" name="kassenzeichenkredit" type="text" placeholder="Referenz ..." class="form-control input-md"  value="">
								</div>
									</div>
									
									<div class="form-group">
                                        <label class="col-sm-2 control-label" for="bruttobetragkr">Bruttobetrag</label>
										<div class="col-md-4">
									<input id="bruttobetragkr" name="bruttobetragkr" type="text" placeholder="" class="form-control input-md req" required="required" value="">
								</div>
									</div>
									
										<div class="form-group">
	                                        <label class="col-sm-2 control-label" for="steuerbetragkr">Steuersatz in Prozent</label>
											<div class="col-md-4">
										<input id="steuerbetragkr" name="steuerbetragkr" type="text" placeholder="" class="form-control input-md req" required="required" value="19">
									</div>
										</div>
									
									<div class="form-group">
                                        <label class="col-sm-2 control-label" for="waehrungkr">Währung</label>
			                            <select id="waehrungkr" name="waehrungkr" class="selectpicker" data-live-search="true">
			                                <option value="EUR">Euro</option>
			                                <option value="USD">US-Dollar</option>
			                                <option value="GBP">British Pounds</option>
										</select>
									</div>
									
									<hr>
   								 <h4 class="col-sm-4">Buchungsdaten:</h4>
									
	 								<div class="form-group">
	                                       <label class="col-sm-2 control-label" for="sollkontokred">Auswahl Sollkonto (Aufwände)</label>
	 		                            <select id="sollkontokred" name="sollkontokred" class="selectpicker" data-live-search="true">
	 									   @foreach($accounts->where('accountType','=','6') as $account)
	                                         <option value="{{ $account->id }}">{{ $account->accountNumber }} {{  $account->accountName}}</option>
	                                        @endforeach
	 		                            </select>
	                                   </div>

									<div class="form-group">
	                                      <label class="col-sm-2 control-label" for="habenkontokred">Auswahl Habenkonto</label>
			                            <select id="habenkontokred" name="habenkontokred" class="selectpicker" data-live-search="true">
										   @foreach($accounts->where('accountType','=','2') as $account)
	                                        <option value="{{ $account->id }}">{{ $account->accountNumber }} {{  $account->accountName}}</option>
	                                       @endforeach
			                            </select>
	                                  </div>
								
									<div class="form-group">
	                                      <label class="col-sm-2 control-label" for="kostenstellekred">Auswahl Kostenstelle</label>
			                            <select id="kostenstellekred" name="kostenstellekred" class="selectpicker" data-live-search="true">
										   @foreach($accounts->where('accountType','=','3') as $account)
	                                        <option value="{{ $account->id }}">{{  $account->accountName}}</option>
	                                       @endforeach
			                            </select>
	                                  </div>

                                    <button style="cursor:pointer" type="submit" class="vw-btn vw-btn-primary">Rechnung erfassen</button>
                                </fieldset>
                            </form>
                        </div>
                        <div class="tab-pane" id="tab2">
                            <div class="mb-4 flex flex-wrap items-end gap-3">
                                <div>
                                    <label class="vw-label" for="billperiodDownload">Jahr</label>
                                    <select id="billperiodDownload" name="billperiodDownload" class="vw-input !w-auto">
                                        <option value="{{ (now()->year)+1 }}">{{ (now()->year)+1 }}</option>
                                        <option value="{{ (now()->year) }}">{{ (now()->year) }}</option>
                                        <option value="{{ (now()->year)-1 }}">{{ (now()->year)-1 }}</option>
                                        <option value="{{ (now()->year)-2 }}">{{ (now()->year)-2 }}</option>
                                        <option value="{{ (now()->year)-3 }}">{{ (now()->year)-3 }}</option>
                                        <option value="{{ (now()->year)-4 }}">{{ (now()->year)-4 }}</option>
                                        <option value="all">Alle</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="vw-label" for="billtypeDownload">Typ</label>
                                    <select id="billtypeDownload" name="billtypeDownload" class="vw-input !w-auto">
                                        <option value="all">Beide</option>
                                        <option value="mb">Mitgliedsbeiträge</option>
                                        <option value="db">Debitoren</option>
                                    </select>
                                </div>
                                <a style="cursor:pointer" id="downloadBills" class="vw-btn vw-btn-primary !py-2 !text-sm">Download als Zip</a>
                            </div>

                            <div class="vw-table-wrap mt-2">
                                <table id="billTable" name="billTable" class="table row-border yajra-datatable w-full">
                                    <thead>
                                    <tr>
                                        <th>Typ</th>
                                        <th>Name</th>
                                        <th>Rechnungsdatum</th>
                                        <th>erstellt am</th>
                                        <th>Schuldner/Gläubiger</th>
                                        <th>Aktionen</th>
                                    </tr>
                                    </thead>
                                    <tbody id="myTable"></tbody>
                                </table>
                            </div>
                        </div>
                        <div class="tab-pane" id="tab3">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <a href="{{ url('/memberTypes') }}" class="vw-dash-card">
                                    <span class="vw-dash-icon"><i data-lucide="wallet" class="h-5 w-5"></i></span>
                                    <span class="font-semibold text-vw-ink">Mitgliedsarten &amp; Beiträge</span>
                                    <span class="text-sm text-slate-500">Beitragssätze je Mitgliedsart</span>
                                </a>
                                <a href="{{ url('/editAccounts') }}" class="vw-dash-card">
                                    <span class="vw-dash-icon"><i data-lucide="book-open" class="h-5 w-5"></i></span>
                                    <span class="font-semibold text-vw-ink">Konten</span>
                                    <span class="text-sm text-slate-500">Soll-, Haben- und Kostenstellen</span>
                                </a>
                                <a href="{{ url('/editBillSettings') }}" class="vw-dash-card">
                                    <span class="vw-dash-icon"><i data-lucide="settings" class="h-5 w-5"></i></span>
                                    <span class="font-semibold text-vw-ink">Rechnungseinstellungen</span>
                                    <span class="text-sm text-slate-500">Absenderdaten und Berichte</span>
                                </a>
                                <a href="{{ url('/editRNumbers') }}" class="vw-dash-card">
                                    <span class="vw-dash-icon"><i data-lucide="hash" class="h-5 w-5"></i></span>
                                    <span class="font-semibold text-vw-ink">Laufende Nummern</span>
                                    <span class="text-sm text-slate-500">Seriennummern je Jahr/Typ</span>
                                </a>
                            </div>
                        </div>
						<div class="tab-pane" id="tab6">
                            <form class="form-horizontal vw-form" method="POST" action="{{ route('printStickers') }}">
        							@csrf
                                    <div class="form-group">
                                        &nbsp;&nbsp;&nbsp;&nbsp;<label class="control-label" for="toggleButton">Adressaufkleber erstellen für</label>&nbsp;&nbsp;
                                        <input type="checkbox" data-toggle="toggle" name="toggleButtonSticker" id="toggleButtonSticker" data-width="200px" data-on="Einzelunternehmen" data-off="Alle&nbsp;Mitglieder&nbsp;(aktiv)">
                                        <input type="hidden" name="selOrAllSticker" id="selOrAllSticker" value="all">
                                        <select id="singlesticker" name="singlesticker[]" multiple disabled class="selectpicker" data-live-search="true" required multiple>
                                            @foreach($members as $member)
                                                <option value="{{$member->id}}">{{$member->display_name}}@if($member->isPerson()) ({{ $member->type_name }})@endif</option>
                                            @endforeach
                                        </select>
                                    </div>
									
                                    <div class="form-group">
                                        &nbsp;&nbsp;&nbsp;&nbsp;<label class="control-label" for="toggleButton">addressiert an:</label>&nbsp;&nbsp;
                                        <input type="checkbox" data-toggle="toggle" name="toggleRechnungSticker" id="toggleRechnungSticker" data-width="200px" data-on="Rechnungskontakte" data-off="Hauptkontakte">
                                        <input type="hidden" name="rechnungSticker" id="rechnungSticker" value="normal">
									</div>
	                                  
                                    <div class="form-group">
                                        &nbsp;&nbsp;&nbsp;&nbsp;<label class="control-label" for="toggleButton">Layout:</label>&nbsp;&nbsp;
                                        <input type="checkbox" data-toggle="toggle" name="toggleStickerOnly" id="toggleStickerOnly" data-width="200px" data-on="Nur Logo" data-off="Adresse und Logo">
                                        <input type="hidden" name="StickerOnly" id="StickerOnly" value="normal">
									</div>  
									  
									<div class="form-group">  
									  &nbsp;&nbsp;&nbsp;&nbsp;<select name="labeltype" id="labeltype">
									    <option value="special" selected>Address-Labels 99,1x38,1mm</option>
									    <option value="universal">Universal-Labels 105x48mm</option>
									  </select>
									</div>
									  <br><br>
									 
									
									<button type="submit" style="cursor:pointer" id="printStickersButton" class="vw-btn vw-btn-primary">Aufkleber erzeugen</button>

                            </form>
						</div>
                    </div>
                </div>
    </x-form.section>
</div>

<div id="billPdfOverlay" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="billPdfOverlayTitle">
	<div id="billPdfOverlayBackdrop" title="Schließen"></div>
	<div id="billPdfOverlayPanel">
		<div id="billPdfOverlayHeader">
			<h2 id="billPdfOverlayTitle">Rechnung</h2>
			<button type="button" id="billPdfOverlayClose" class="vw-btn vw-btn-ghost !py-1 !px-2 !text-lg" aria-label="Schließen">&times;</button>
		</div>
		<iframe id="billPdfOverlayFrame" title="Rechnung PDF"></iframe>
		<div id="billPdfOverlayFooter">
			<a id="billPdfOverlayOpenTab" class="vw-btn vw-btn-ghost !py-2 !text-sm" href="#" target="_blank" rel="noopener">In neuem Tab öffnen</a>
			<button type="button" id="billPdfOverlayCloseBottom" class="vw-btn vw-btn-primary !py-2 !text-sm">Schließen</button>
		</div>
	</div>
</div>
@endsection
