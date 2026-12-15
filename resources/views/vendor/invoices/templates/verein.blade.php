 @php
	$vwColors = app(\App\Services\ThemeService::class)->mailColors();
	$vwInk = $vwColors['ink'];
	$vwDeep = $vwColors['deep'];
@endphp
<!DOCTYPE html>
<html>
<head>
<title>{{ $invoice->name }}</title>
<style type="text/css">

	body {
	    font-family: sans-serif;
        font-size: 10px;
	}
	div.rightside {
		text-align:right;
	}
	div.whole {
		margin-left:40px;
		width:640px;
	}
	table.rightside > tbody > tr > td {
		text-align:right;
		font-size:10px;
	}
	
	table.rightside {
		float:right;
	}
	
	table.bluetable {
		width:100%;
	}
	
	table.bluetable > thead > tr > th {
		color:white;
		background-color:{{ $vwInk }};
		
	}
	
	table.bluetable > tbody > tr > td {
		color:white;
		background-color:{{ $vwDeep }};
		text-align:center;
	}
	
	div.sectionBill1 {
		position:absolute;
		top:450px;
	}
	
	div.sectionBill2 {
		position:absolute;
		top:540px;
	}
	div.billnote {
		position:absolute;
		bottom:10px;
		color: {{ $vwDeep }};
	}
	
	table.billtable {
		border-spacing: 20px;
  	  	border-collapse: collapse;
  		width:100%;
		border-collapse: collapse;
	}
	table.billtable > thead > tr > th {
		color:white;
		font-size:13px;
		padding: 14px;
		background-color:{{ $vwInk }};
		
	}
	table.billtable > tbody > tr > td {
		color:black;
		padding: 5px;
		font-size:11px;
		/*background-color:	rgb(135, 193, 230);*/
		text-align:center;
	}

	
</style>
</head>

<body>


				<div class="whole">
					<div style="float: left;" >
						{{-- Header --}}
					    <br><br>
						@if($invoice->logo)
					   	 	<img width="120px" height="120px" src='{{ $invoice->getLogo() }}'>
					    @endif
						<br><br>
					    <h3>
					      Empfänger
					    </h3>
					    <p style="max-width: 270px;">
					      <b>{{ $invoice->buyer->custom_fields['recv_line1'] }}</b><br>
						  @if(!empty($invoice->buyer->custom_fields['recv_line2']))
						  	{{ $invoice->buyer->custom_fields['recv_line2'] }}
						  @endif<br>
						  
						  {{ $invoice->buyer->custom_fields['recv_line3'] }}<br> {{ $invoice->buyer->custom_fields['recv_line4'] }}<br> {{ $invoice->buyer->custom_fields['recv_line5'] }}<br>@if(!empty($invoice->buyer->custom_fields['recv_line6'])) {{ $invoice->buyer->custom_fields['recv_line6'] }} @endif<br><br> USt-IdNr.: {{ $invoice->buyer->vat }}
					    </p>
	
						<!--<table style="margin-right:20px;">
							<tbody>
								<tr>
									<td style="color:{{ $vwDeep }};">@</td>
									<td>{{ $invoice->buyer->custom_fields['email'] }}</td>
								</tr>
								<tr>
									<td style="color:{{ $vwDeep }};">tel</td>
									<td>{{ $invoice->buyer->phone }}</td>
								</tr>
							</tbody>
						</table>-->
					</div>
					<div class="rightside">
			      	  <p style="font-size:16px;font-weight:bold;">
				        {{ $invoice->seller->name }}<br></p><p> {{ $invoice->seller->address }}<br> {{ $invoice->seller->code }}<br> {{ $invoice->seller->vat }}
				      </p>
		  			  <table class="rightside">
					  		<tbody>
					  			<tr>
					  				<td style="color:{{ $vwDeep }};">@</td>
                      				<td>{{ $invoice->seller->email }}</td>
					  			</tr>
					  			<tr>
					  				<td style="color:{{ $vwDeep }};">tel</td>
					  				<td>{{ $invoice->seller->phone }}</td>
					  			</tr>
					  			<tr>
					  				<td style="color:{{ $vwDeep }};">fax</td>
					  				<td>{{ $invoice->seller->fax }}</td>
					  			</tr>
					  			<tr>
					  				<td style="color:{{ $vwDeep }};">web</td>
                      				<td>{{ $invoice->seller->custom_fields['website'] }}</td>
					  			</tr>
					  			<tr>
					  				<td colspan="2"><p style="color:{{ $vwDeep }};">Vorstand</p>{{ $invoice->seller->custom_fields['vorstand1'] }}<br>{{ $invoice->seller->custom_fields['vorstand2'] }}<br>{{ $invoice->seller->custom_fields['vorstand3'] }}<br>{{ $invoice->seller->custom_fields['vorstand4'] }}<br>{{ $invoice->seller->custom_fields['vorstand5'] }}<br><br>{{ $invoice->seller->custom_fields['gericht'] }}<br>Steuer-Nr. {{ $invoice->seller->custom_fields['steuernr'] }}<br>USt-IdNr. {{ $invoice->seller->custom_fields['ustid'] }}<br><p style="color:{{ $vwDeep }};">Bankverbindung</p>{{ $invoice->seller->custom_fields['bank'] }}<br><b>IBAN:</b>{{ $invoice->seller->custom_fields['iban'] }}<br><b>BIC-/SWIFT-Code:</b> {{ $invoice->seller->custom_fields['bic'] }}</td>
					  			</tr>

								<tr><td colspan="2">
									<br><br>
									<h1>
										@if(!empty($invoice->name) && str_contains(mb_strtoupper($invoice->name), 'STORNO'))
											STORNORECHNUNG
										@else
											RECHNUNG
										@endif
									</h1></td>
								</tr>
							</tbody>
						</table>
					</div>
					<div class="sectionBill1">
						<table class="bluetable">
							<thead>
								<tr>
									<th scope="col">Bearbeiter</th>
									<th scope="col">Zahlungsbedingungen</th>
									<th scope="col">Rechnungsdatum</th>
								</tr>
							</thead>
							<tbody>
								<tr>
									<td>{{ $invoice->buyer->custom_fields['bearbeiter'] }}</td>
									<td>Fällig bei Erhalt ohne Abzüge</td>
									<td>{{ $invoice->seller->custom_fields['paydate'] }}</td>
								</tr>
					  		</tbody>
						</table>
						<!-- SEPARATOR -->
						<br>
						<table class="bluetable">
							<thead>
								<tr>
									<th scope="col">@if(isset($invoice->buyer->custom_fields['mitgliedsnummer'])) Mitgliedsnummer @else Debitornummer @endif</th>
									@if($invoice->buyer->custom_fields['kennungstyp'] == 'banf')
									<th scope="col">BANF-Nummer</th>
									@endif
									@if($invoice->buyer->custom_fields['kennungstyp'] == 'referenz')
									<th scope="col">Kassenzeichen/Referenz</th>
									@endif
									<th scope="col">Rechnungs-Nr.</th>
									<th scope="col">Zahlungsfrist</th>
								</tr>
							</thead>
							<tbody>
								<tr>
									<td>@if(isset($invoice->buyer->custom_fields['mitgliedsnummer'])) {{ $invoice->buyer->custom_fields['mitgliedsnummer'] }} @else {{ $invoice->buyer->custom_fields['debitnummer'] }} @endif</td>
									@if($invoice->buyer->custom_fields['kennungstyp'] != "")
									<td>{{ $invoice->buyer->custom_fields['kennung'] }}</td>
									@endif
									<td>{{ $invoice->seller->custom_fields['serial'] }}</td>
									<td>{{ $invoice->seller->custom_fields['frist'] }}</td>
								</tr>
					  		</tbody>
						</table>
					</div>
					<div class="sectionBill2">
						<!-- SEPARATOR -->
						<br><br>
				        <table class="billtable">
				            <thead>
				                <tr>
				                    <th scope="col" class="border-0 pl-0">{{ __('invoices::invoice.description') }}</th>
				                    @if($invoice->hasItemUnits)
				                        <th scope="col" class="text-center border-0">{{ __('invoices::invoice.units') }}</th>
				                    @endif
				                    <th scope="col" class="text-center border-0">{{ __('invoices::invoice.quantity') }}</th>
				                    <th scope="col" class="text-right border-0">{{ __('invoices::invoice.price') }}</th>
				                    @if($invoice->hasItemDiscount)
				                        <th scope="col" class="text-right border-0">{{ __('invoices::invoice.discount') }}</th>
				                    @endif
				                    @if($invoice->hasItemTax)
				                        <th scope="col" class="text-right border-0">{{ __('invoices::invoice.tax') }}</th>
				                    @endif
				                    <th scope="col" class="text-right border-0 pr-0">{{ __('invoices::invoice.sub_total') }}</th>
				                </tr>
				            </thead>
				            <tbody>
				                {{-- Items --}}
				                @foreach($invoice->items as $item)
				                <tr>
				                    <td class="pl-0">{{ $item->title }}</td>
				                    @if($invoice->hasItemUnits)
				                        <td class="text-center">{{ $item->units }}</td>
				                    @endif
				                    <td class="text-center">{{ $item->quantity }}</td>
				                    <td class="text-right">
				                        {{ $invoice->formatCurrency($item->price_per_unit) }}
				                    </td>
				                    @if($invoice->hasItemDiscount)
				                        <td class="text-right">
				                            {{ $invoice->formatCurrency($item->discount) }}
				                        </td>
				                    @endif
				                    @if($invoice->hasItemTax)
				                        <td class="text-right">
				                            {{ $invoice->formatCurrency($item->tax) }}
				                        </td>
				                    @endif

				                    <td class="text-right pr-0">
				                        {{ $invoice->formatCurrency($item->sub_total_price) }}
				                    </td>
				                </tr>
								<tr>
									<td colspan="7" style="padding:0;"><hr></td>
								</tr>
				                @endforeach
				                {{-- Summary --}}
				                @if($invoice->hasItemOrInvoiceDiscount())
				                    <tr>
				                        <td colspan="{{ $invoice->table_columns - 2 }}" class="border-0"></td>
				                        <td class="text-right pl-0">{{ __('invoices::invoice.total_discount') }}</td>
				                        <td class="text-right pr-0">
				                            {{ $invoice->formatCurrency($invoice->total_discount) }}
				                        </td>
				                    </tr>
				                @endif
				                @if($invoice->taxable_amount)
				                    <tr>
				                        <td colspan="{{ $invoice->table_columns - 2 }}" class="border-0"></td>
				                        <td class="text-right pl-0">{{ __('invoices::invoice.taxable_amount') }}</td>
				                        <td class="text-right pr-0">
				                            {{ $invoice->formatCurrency($invoice->taxable_amount) }}
				                        </td>
				                    </tr>
				                @endif
				                @if($invoice->tax_rate)
				                    <tr>
				                        <td colspan="{{ $invoice->table_columns - 2 }}" class="border-0"></td>
				                        <td class="text-right pl-0">{{ __('invoices::invoice.tax_rate') }}</td>
				                        <td class="text-right pr-0">
				                            {{ $invoice->tax_rate }}%
				                        </td>
				                    </tr>
				                @endif
				                @if($invoice->hasItemOrInvoiceTax())
				                    <tr>
				                        <td colspan="{{ $invoice->table_columns - 2 }}" class="border-0"></td>
				                        <td class="text-right pl-0">{{ __('invoices::invoice.total_taxes') }}</td>
				                        <td class="text-right pr-0">
				                            {{ $invoice->formatCurrency($invoice->total_taxes) }}
				                        </td>
				                    </tr>
				                @endif
				                @if($invoice->shipping_amount)
				                    <tr>
				                        <td colspan="{{ $invoice->table_columns - 2 }}" class="border-0"></td>
				                        <td class="text-right pl-0">{{ __('invoices::invoice.shipping') }}</td>
				                        <td class="text-right pr-0">
				                            {{ $invoice->formatCurrency($invoice->shipping_amount) }}
				                        </td>
				                    </tr>
				                @endif
									<tr><td colspan="2"><td colspan="2"><hr></tr>
				                    <tr>
				                        <td colspan="{{ $invoice->table_columns - 2 }}" class="border-0"></td>
				                        <td class="text-right pl-0"><b>{{ __('invoices::invoice.total_amount') }}</b></td>
				                        <td class="text-right pr-0 total-amount">
				                            {{ $invoice->formatCurrency($invoice->total_amount) }}
				                        </td>
				                    </tr>
				            </tbody>
				        </table>
					</div>
					
					<div class="billnote" >
						<p style="text-align:center;">{{$invoice->seller->custom_fields['note']}}</span>
					</div>	
				</div>
				
			
        <script type="text/php">
            if (isset($pdf) && $PAGE_COUNT > 1) {
                $text = "Page {PAGE_NUM} / {PAGE_COUNT}";
                $size = 10;
                // Verwende Helvetica für die Seitenzahlen, um konsistent mit dem restlichen Dokument zu sein
                $font = $fontMetrics->getFont("sans-serif");
                $width = $fontMetrics->get_text_width($text, $font, $size) / 2;
                $x = ($pdf->get_width() - $width);
                $y = $pdf->get_height() - 35;
                $pdf->page_text($x, $y, $text, $font, $size);
            }
        </script>
</body>

</html> 